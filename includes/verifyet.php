<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

function verifyet_api_key(): string
{
    $key = trim((string) setting('verify_et_api_key', ''));
    if ($key !== '') {
        return $key;
    }

    $row = db()->query("SELECT api_key FROM integrations WHERE provider = 'verify_et' LIMIT 1")->fetch();
    return trim((string) ($row['api_key'] ?? ''));
}

function verifyet_base_url(): string
{
    return rtrim((string) setting('verify_et_api_base', 'https://verify.et'), '/') ?: 'https://verify.et';
}

function verifyet_request(string $method, string $path, ?array $payload = null, array $extraHeaders = []): array
{
    $key = verifyet_api_key();
    if ($key === '') {
        return ['ok' => false, 'status' => 0, 'message' => 'Verify.ET API key is missing. Add it in Admin → API Integrations.'];
    }

    $headers = array_merge([
        'Accept: application/json',
        'x-api-key: ' . $key,
    ], $extraHeaders);

    $ch = curl_init(verifyet_base_url() . $path);
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];

    if ($payload !== null) {
        $headers[] = 'Content-Type: application/json';
        $options[CURLOPT_HTTPHEADER] = $headers;
        $options[CURLOPT_POSTFIELDS] = json_encode($payload);
    }

    $caBundle = dirname(__DIR__) . '/cacert.pem';
    if (is_file($caBundle)) {
        $options[CURLOPT_CAINFO] = $caBundle;
    }

    curl_setopt_array($ch, $options);
    $body = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'status' => 0, 'message' => 'Could not reach Verify.ET. ' . $error];
    }

    $json = json_decode($body, true);
    if (!is_array($json)) {
        return ['ok' => false, 'status' => $status, 'message' => 'Verify.ET returned an unexpected response.'];
    }

    $json['_status'] = $status;
    $json['_ok'] = $status >= 200 && $status < 300;
    if (empty($json['message']) && $status >= 400) {
        $json['message'] = 'Verify.ET request failed.';
    }

    return $json;
}

function verifyet_test_connection(): array
{
    if (verifyet_api_key() === '') {
        return ['ok' => false, 'message' => 'Add the Verify.ET API key first.'];
    }

    $result = verifyet_request('GET', '/api/credits/balance');
    $status = (int) ($result['_status'] ?? 0);
    if ($status === 401 || $status === 403) {
        return ['ok' => false, 'message' => 'Verify.ET rejected the API key. Check the key and its verification permissions.'];
    }
    if (!empty($result['_ok'])) {
        return ['ok' => true, 'message' => 'Verify.ET accepted the API key.'];
    }

    $history = verifyet_request('GET', '/api/verify/history?limit=1');
    if (!empty($history['_ok'])) {
        return ['ok' => true, 'message' => 'Verify.ET accepted the API key.'];
    }

    return ['ok' => false, 'message' => (string) ($result['message'] ?? $history['message'] ?? 'Could not verify the Verify.ET key.')];
}

function payment_methods_allowed(): array
{
    return [
        'telebirr' => 'Telebirr',
        'cbe' => 'CBE',
    ];
}

function normalize_payment_method(string $method): string
{
    $value = strtolower(trim($method));
    $value = str_replace([' ', '-', '_'], '', $value);
    if (in_array($value, ['telebirr', 'telebir'], true)) {
        return 'telebirr';
    }
    if (in_array($value, ['cbe', 'cbebirr', 'commercialbankofethiopia'], true)) {
        return 'cbe';
    }

    return '';
}

function paying_account_method(array $account): string
{
    $haystack = strtolower(($account['institution'] ?? '') . ' ' . ($account['provider'] ?? '') . ' ' . ($account['account_name'] ?? ''));
    if (str_contains($haystack, 'tele')) {
        return 'telebirr';
    }
    if (str_contains($haystack, 'cbe') || str_contains($haystack, 'commercial')) {
        return 'cbe';
    }

    return '';
}

function paying_account_method_label(array $account): string
{
    $method = paying_account_method($account);
    if ($method === 'telebirr') {
        return 'Telebirr';
    }
    if ($method === 'cbe') {
        return 'CBE';
    }

    return (string) (($account['institution'] ?? '') ?: ($account['provider'] ?? '') ?: '—');
}

function paying_accounts_for(string $bank): array
{
    $rows = db()->query("SELECT * FROM accounts WHERE kind = 'paying' AND status = 'active' ORDER BY is_default DESC, id DESC")->fetchAll();
    $matched = [];
    foreach ($rows as $row) {
        if (paying_account_method($row) === $bank) {
            $matched[] = $row;
        }
    }

    return $matched;
}

function default_paying_account(string $bank): ?array
{
    $rows = paying_accounts_for($bank);
    return $rows[0] ?? null;
}

function verifyet_amount_minor($amount): int
{
    if (is_string($amount)) {
        $amount = str_replace([',', ' '], '', $amount);
    }
    if (!is_numeric($amount)) {
        return 0;
    }

    return (int) round(((float) $amount) * 100);
}

function verifyet_result_item(array $response): array
{
    $data = $response['data'] ?? null;
    if (isset($data[0]) && is_array($data[0])) {
        return $data[0];
    }
    if (is_array($data) && (isset($data['verified']) || isset($data['amount']) || isset($data['status']))) {
        return $data;
    }
    if (isset($response['verification']) && is_array($response['verification'])) {
        return $response['verification'];
    }

    return [];
}

function verifyet_is_verified(array $item): bool
{
    if (!empty($item['verified'])) {
        return true;
    }

    $status = strtolower((string) ($item['status'] ?? ''));
    return in_array($status, ['success', 'verified', 'successful'], true);
}

function verifyet_poll(string $requestId, int $timeoutMs = 40000): array
{
    $deadline = (int) (microtime(true) * 1000) + $timeoutMs;
    $last = [];
    while ((int) (microtime(true) * 1000) < $deadline) {
        $last = verifyet_request('GET', '/api/verify/' . rawurlencode($requestId));
        $item = verifyet_result_item($last);
        $processing = strtolower((string) ($item['processingStatus'] ?? $last['data']['processingStatus'] ?? ''));
        if (in_array($processing, ['completed', 'failed'], true) || verifyet_is_verified($item)) {
            return $last;
        }
        usleep(1500000);
    }

    return $last ?: ['ok' => false, 'message' => 'Payment verification is still running. Submit the same receipt again in a few seconds.'];
}

function verify_equb_receipt_payment(array $equb, int $memberId, string $method, string $reference, string $accountSuffix = '', string $idempotencyPrefix = 'equb-pay'): array
{
    $bank = normalize_payment_method($method);
    $reference = trim($reference);
    $accountSuffix = preg_replace('/\D+/', '', $accountSuffix) ?? '';
    set_time_limit(90);

    if ($bank === '') {
        throw new RuntimeException('Pay with Telebirr or CBE only.');
    }
    if ($reference === '') {
        throw new RuntimeException($bank === 'cbe' ? 'Enter the CBE receipt ID or receipt link.' : 'Enter the Telebirr transaction number.');
    }
    if (verifyet_api_key() === '') {
        throw new RuntimeException('Payment verification is not configured yet. Ask the administrator to add the Verify.ET API key.');
    }

    $used = query_value(
        "SELECT id FROM transactions WHERE reference_no = ? AND status IN ('pending','processing','successful') LIMIT 1",
        [$reference]
    );
    if ($used) {
        throw new RuntimeException('This payment reference was already used.');
    }

    $payload = ['bank' => $bank];
    if ($bank === 'telebirr') {
        $payload['transactionNumber'] = $reference;
        $payload['reference'] = $reference;
    } else {
        $payload['reference'] = $reference;
        $payload['referenceNumber'] = $reference;
        if (preg_match('/^FT/i', $reference)) {
            $account = default_paying_account('cbe');
            $suffix = $accountSuffix !== '' ? $accountSuffix : substr(preg_replace('/\D+/', '', (string) ($account['account_number'] ?? '')) ?? '', -8);
            if (strlen($suffix) < 8 && empty($account['account_number'])) {
                throw new RuntimeException('This CBE FT reference needs the last 8 digits of the receiving account.');
            }
            if (!empty($account['account_number'])) {
                $payload['accountNumber'] = preg_replace('/\D+/', '', (string) $account['account_number']);
            }
            if (strlen($suffix) >= 8) {
                $payload['accountSuffix'] = substr($suffix, -8);
            }
        }
    }

    $receiver = default_paying_account($bank);
    if (!empty($receiver['account_number'])) {
        $payload['settlementAccount'] = (string) $receiver['account_number'];
    }

    $waitMs = $bank === 'telebirr' ? 8000 : 5000;
    $idempotency = $idempotencyPrefix . '-' . (int) $equb['id'] . '-' . $memberId . '-' . substr(hash('sha256', $bank . '|' . $reference), 0, 24);
    $response = verifyet_request(
        'POST',
        '/api/verify?waitMs=' . $waitMs,
        $payload,
        ['Idempotency-Key: ' . $idempotency]
    );

    $status = (int) ($response['_status'] ?? 0);
    if ($status === 401 || $status === 403) {
        throw new RuntimeException('Verify.ET rejected the API key. Ask the administrator to update it.');
    }
    if ($status === 402) {
        throw new RuntimeException('Verify.ET credits are finished. Ask the administrator to top up the Verify.ET account.');
    }
    if ($status === 429 || $status === 503) {
        throw new RuntimeException('Verify.ET is busy. Wait a few seconds and try again.');
    }
    if ($status >= 400 || (isset($response['success']) && $response['success'] === false)) {
        throw new RuntimeException((string) ($response['message'] ?? 'Could not verify this payment.'));
    }

    $requestId = (string) ($response['requestId'] ?? $response['verification']['requestId'] ?? '');
    if ($status === 202 && $requestId !== '') {
        verifyet_poll($requestId);
        $replay = verifyet_request(
            'POST',
            '/api/verify?waitMs=' . $waitMs,
            $payload,
            ['Idempotency-Key: ' . $idempotency]
        );
        if (!empty($replay['_ok']) || (int) ($replay['_status'] ?? 0) === 200) {
            $response = $replay;
        }
    }

    $item = verifyet_result_item($response);
    $processing = strtolower((string) ($item['processingStatus'] ?? $response['verification']['processingStatus'] ?? ''));
    if ($processing === 'queued' || $processing === 'running' || $processing === 'pending') {
        throw new RuntimeException('Payment verification is still running. Submit the same receipt again in a few seconds.');
    }
    if (!verifyet_is_verified($item)) {
        throw new RuntimeException((string) ($response['message'] ?? 'This Telebirr or CBE payment could not be verified.'));
    }

    $paidMinor = verifyet_amount_minor($item['amount'] ?? 0);
    $dueMinor = (int) $equb['contribution_amount'];
    if ($paidMinor <= 0) {
        throw new RuntimeException('Verify.ET confirmed the receipt but did not return an amount.');
    }
    if ($paidMinor !== $dueMinor) {
        throw new RuntimeException(t('The verified amount is {paid}. This Equb requires {due}.', [
            'paid' => money_format_minor($paidMinor),
            'due' => money_format_minor($dueMinor),
        ]));
    }

    $match = $item['settlementAccountMatch'] ?? null;
    if (is_array($match) && array_key_exists('matched', $match) && $match['matched'] === false) {
        $reason = (string) ($match['reason'] ?? '');
        if (in_array($reason, ['candidate_account_mismatch', 'ambiguous_registered_accounts'], true)) {
            throw new RuntimeException('This payment was not sent to the Digital Equb receiving account.');
        }
    }

    $history = $item['confirmationHistory'] ?? [];
    $confirmCount = (int) ($history['confirmationCount'] ?? 0);
    if ($confirmCount > 1 || (!empty($history['confirmedBefore']) && empty($history['isFirstConfirmation']) && $confirmCount !== 1)) {
        throw new RuntimeException('This receipt was already confirmed before. Use a new payment.');
    }

    return [
        'bank' => $bank,
        'reference' => $reference,
        'amount' => $paidMinor,
        'request_id' => $requestId,
        'sender' => (string) ($item['senderName'] ?? ''),
        'receiver' => (string) ($item['receiverName'] ?? ''),
    ];
}

function verify_join_payment(array $equb, int $memberId, string $method, string $reference, string $accountSuffix = ''): array
{
    $already = (int) query_value('SELECT COUNT(*) FROM equb_members WHERE equb_id = ? AND member_id = ?', [(int) $equb['id'], $memberId]);
    if ($already) {
        throw new RuntimeException('You already joined this Equb.');
    }
    if (equb_member_count((int) $equb['id']) >= (int) $equb['total_members']) {
        throw new RuntimeException('This Equb has no remaining membership slots.');
    }

    return verify_equb_receipt_payment($equb, $memberId, $method, $reference, $accountSuffix, 'equb-join');
}

function join_equb_with_verified_payment(array $equb, int $memberId, string $method, string $reference, string $accountSuffix = ''): void
{
    $verified = verify_join_payment($equb, $memberId, $method, $reference, $accountSuffix);
    join_equb_member($equb, $memberId, $verified['bank'], $verified['reference'], 'successful');
    activity_log($memberId, 'join_equb', 'Joined ' . $equb['name'] . ' after Verify.ET confirmed ' . $verified['bank'] . ' ' . $verified['reference']);
}

function member_app_return_path(): string
{
    $script = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    if (!preg_match('/^[a-z0-9._-]+\.php$/i', $script)) {
        $script = 'index.php';
    }
    $query = trim((string) ($_SERVER['QUERY_STRING'] ?? ''));

    return $query !== '' ? $script . '?' . $query : $script;
}

function remember_contribution_modal(int $equbId, string $error = ''): void
{
    $_SESSION['contrib_reopen_equb'] = $equbId;
    if ($error !== '') {
        $_SESSION['contrib_reopen_error'] = $error;
    }
}

function take_contribution_modal_reopen(): int
{
    $id = (int) ($_SESSION['contrib_reopen_equb'] ?? 0);
    unset($_SESSION['contrib_reopen_equb']);
    return $id;
}

function take_contribution_modal_error(): string
{
    $error = (string) ($_SESSION['contrib_reopen_error'] ?? '');
    unset($_SESSION['contrib_reopen_error']);
    return $error;
}

function pay_contribution_with_verified_payment(array $equb, int $memberId, string $joinedAt, string $method, string $reference, string $accountSuffix = ''): void
{
    $membership = (int) query_value('SELECT COUNT(*) FROM equb_members WHERE equb_id = ? AND member_id = ?', [(int) $equb['id'], $memberId]);
    if (!$membership) {
        throw new RuntimeException('You are not a member of this Equb.');
    }
    $state = member_contribution_due_state($equb, $memberId, $joinedAt);
    if (!empty($state['complete'])) {
        throw new RuntimeException('You have paid all contributions for this Equb.');
    }
    if (empty($state['payable'])) {
        throw new RuntimeException(t('This contribution is not due yet. Next due date is {date}.', ['date' => ui_date($state['due_date'] ?: null)]));
    }

    $verified = verify_equb_receipt_payment($equb, $memberId, $method, $reference, $accountSuffix, 'equb-contrib');
    record_verified_contribution($equb, $memberId, $joinedAt, $verified['bank'], $verified['reference']);
}

function handle_member_contribution_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || (string) ($_POST['action'] ?? '') !== 'pay_contribution') {
        return;
    }

    $member = current_member();
    if (!$member || ($member['status'] ?? '') !== 'active' || !empty($member['deleted_at'])) {
        return;
    }

    $returnTo = member_app_return_path();
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash_set('error', t('Your session expired. Try again.'));
        redirect($returnTo);
    }

    $equbId = (int) ($_POST['equb_id'] ?? 0);
    $equbStmt = db()->prepare("SELECT * FROM equbs WHERE id = ? AND status IN ('upcoming','active')");
    $equbStmt->execute([$equbId]);
    $equb = $equbStmt->fetch();
    $joinedAt = (string) query_value('SELECT joined_at FROM equb_members WHERE equb_id = ? AND member_id = ?', [$equbId, (int) $member['id']]);
    $method = trim((string) ($_POST['payment_method'] ?? ''));
    $reference = trim((string) ($_POST['reference_no'] ?? ''));
    $suffix = trim((string) ($_POST['account_suffix'] ?? ''));

    if (!$equb || $joinedAt === '') {
        flash_set('error', t('You are not a member of this Equb.'));
        redirect($returnTo);
    }
    if ($method === '' || $reference === '') {
        remember_contribution_modal($equbId, 'Pay the contribution with Telebirr or CBE, then enter the receipt number.');
        flash_set('error', t('Pay the contribution with Telebirr or CBE, then enter the receipt number.'));
        redirect($returnTo);
    }

    try {
        pay_contribution_with_verified_payment($equb, (int) $member['id'], $joinedAt, $method, $reference, $suffix);
        flash_set('success', t('Payment verified. Your contribution for {name} is recorded.', ['name' => $equb['name']]));
    } catch (Throwable $e) {
        remember_contribution_modal($equbId, $e->getMessage());
        flash_set('error', t($e->getMessage()));
    }
    redirect($returnTo);
}

function default_join_agreement(): string
{
    return <<<'TEXT'
የዲጂታል ዕቁብ አባልነት ስምምነት ውል

1. የውሉ ዓላማ

ይህ ውል በዲጂታል ዕቁብ አባላት መካከል የሚኖረውን የአባልነት ግንኙነት፣ የአባላት መብትና ግዴታ፣ የዲጂታል ዕቁብ አስተዳደር፣ የክፍያ ሥርዓት እና ሌሎች ከዲጂታል ዕቁብ ጋር የተያያዙ ጉዳዮችን ለመወሰን የተዘጋጀ ነው።

2. የአባልነት መስፈርት

2.1. ዲጂታል ዕቁቡን ለመቀላቀል አባሉ በዲጂታል ዕቁቡ የተወሰኑትን መስፈርቶች ማሟላት አለበት።

2.2. አባሉ የተሟላ እና ትክክለኛ የግል መረጃ ማቅረብ አለበት።

2.3. አባሉ የዲጂታል ዕቁቡን ደንብና የውል መመሪያዎች ማክበር አለበት።

2.4. አባሉ የዲጂታል ዕቁቡን መዋጮ በወቅቱ መክፈል አለበት።

2.5. አባሉ በዲጂታል ዕቁቡ ውስጥ የሚከናወኑ ስብሰባዎችና ውሳኔዎች ላይ ተሳትፎ ማድረግ ይችላል።

3. የአባላት መብት

3.1. እያንዳንዱ አባል በዲጂታል ዕቁቡ ውስጥ እኩል መብት አለው።

3.2. አባሉ በዲጂታል ዕቁቡ ውሳኔዎች ላይ ሀሳቡን የመግለጽ መብት አለው።

3.3. አባሉ የዲጂታል ዕቁቡን የገንዘብ ሁኔታ ለማወቅ መብት አለው።

4. የአባላት ግዴታ

4.1. አባሉ የተወሰነውን የዲጂታል ዕቁብ መዋጮ በወቅቱ መክፈል አለበት።

4.2. አባሉ የዲጂታል ዕቁቡን ደንብና ውል ማክበር አለበት።

4.3. አባሉ ሌሎች የዲጂታል ዕቁብ አባላትን ማክበርና የዲጂታል ዕቁቡን ሰላም መጠበቅ አለበት።

4.4. አባሉ በዲጂታል ዕቁቡ ውስጥ የሚሰጡ ሕጋዊ ውሳኔዎችን ማክበር አለበት።

5. የመዋጮ ክፍያ

5.1. እያንዳንዱ አባል በዲጂታል ዕቁቡ የተወሰነውን የመዋጮ መጠን መክፈል አለበት።

5.2. የዲጂታል ዕቁብ መዋጮ ክፍያ በተወሰነው ቀን ውስጥ መፈጸም አለበት።

5.3. አባል መዋጮውን በወቅቱ ካልከፈለ በዲጂታል ዕቁቡ የተወሰነው ቅጣት ሊጣልበት ይችላል።

6. የዕጣ ክፍያ

6.1. እያንዳንዱ አባል የዲጂታል ዕቁብ ዕጣውን በተወሰነለት ጊዜ ይቀበላል።

6.2. የዕጣ ክፍያ በዲጂታል ዕቁቡ በተወሰነው ሥርዓት መሠረት ይፈጸማል።

6.3. የዕጣ ተቀባዩ የዲጂታል ዕቁቡን የክፍያ ሂደት ማክበር አለበት።

7. የዲጂታል ዕቁብ አስተዳደር

7.1. የዲጂታል ዕቁብ ኃላፊዎች የዕቁቡን ገንዘብና ሰነዶች በኃላፊነት መያዝ አለባቸው።

7.2. የዲጂታል ዕቁቡ የገንዘብ ሁኔታ ለአባላት ግልጽ መሆን አለበት።

7.3. ማንኛውም የዲጂታል ዕቁብ ገንዘብ ለዕቁቡ ዓላማ ብቻ መዋል አለበት።

8. የአባል ሞት

8.1. አባል በሞት ከተለየ የዲጂታል ዕቁብ መብቱ ለሕጋዊ ወራሾቹ በሚመለከተው ሕግ መሠረት ይተላለፋል።

8.2. የዲጂታል ዕቁብ ኃላፊዎች የሟች አባልን የገንዘብ መብት ለሕጋዊ ወራሾች ለማስተላለፍ ተገቢውን ሂደት ይከተላሉ።

9. የውል ማሻሻያ

9.1. ይህ የዲጂታል ዕቁብ ውል በአባላት በሚደረግ ስምምነት ሊሻሻል ይችላል።

9.2. ማንኛውም ማሻሻያ በጽሁፍ መደረግና በአባላት መፈረም አለበት።

10. የጉዳይ መፍትሔ

10.1. በዲጂታል ዕቁብ አባላት መካከል የሚነሳ ማንኛውም አለመግባባት በመጀመሪያ በውይይትና በስምምነት ለመፍታት ጥረት ይደረጋል።

10.2. በስምምነት ሊፈታ ካልቻለ በሚመለከተው የሕግ አካል መሠረት መፍትሔ ይፈለጋል።

11. የውሉ ተፈጻሚነት

11.1. ይህ የዲጂታል ዕቁብ ውል አባሉ በመፈረሙ ከተፈረመበት ቀን ጀምሮ ተፈጻሚ ይሆናል።

11.2. አባሉ ይህንን የዲጂታል ዕቁብ ውል በመፈረሙ በውሉ የተደነገጉትን ሁሉንም ደንቦች ለማክበር ተስማምቷል።
TEXT;
}

function join_agreement_text(): string
{
    $saved = trim((string) setting('join_agreement', ''));

    return $saved !== '' ? $saved : default_join_agreement();
}

function join_agreement_accepted(): bool
{
    return isset($_POST['join_agreement']) && (string) $_POST['join_agreement'] === '1';
}

function remember_join_modal(int $equbId, string $error = ''): void
{
    $_SESSION['join_reopen_equb'] = $equbId;
    if ($error !== '') {
        $_SESSION['join_reopen_error'] = $error;
    }
}

function take_join_modal_reopen(): int
{
    $id = (int) ($_SESSION['join_reopen_equb'] ?? 0);
    unset($_SESSION['join_reopen_equb']);
    return $id;
}

function take_join_modal_error(): string
{
    $error = (string) ($_SESSION['join_reopen_error'] ?? '');
    unset($_SESSION['join_reopen_error']);
    return $error;
}

function render_join_open_button(array $equb): void
{
    $member = current_member();
    if ($member && !member_payout_account($member)) {
        ?>
        <a class="btn" href="payout-account.php?next=join&equb=<?= h(equb_public_id($equb)) ?>"><?= th('Save payout account to join') ?></a>
        <?php
        return;
    }
    ?>
    <button class="btn" type="button" data-open-join="join-modal-<?= (int) $equb['id'] ?>"><?= th('Join Equb') ?></button>
    <?php
}

function render_join_payment_modal(array $equb, bool $open = false, string $error = ''): void
{
    $amount = money_format_minor((int) $equb['contribution_amount']);
    $telebirr = default_paying_account('telebirr');
    $cbe = default_paying_account('cbe');
    $late = fee_label($equb['late_fee_type'] ?? 'fixed', (int) ($equb['late_fee_value'] ?? 0));
    $commission = fee_label($equb['commission_type'] ?? 'fixed', (int) ($equb['commission_value'] ?? 0));
    $modalId = 'join-modal-' . (int) $equb['id'];
    ?>
    <div class="join-modal<?= $open ? ' is-open' : '' ?>" id="<?= h($modalId) ?>" <?= $open ? '' : 'hidden' ?>>
        <div class="join-modal-backdrop" data-close-join></div>
        <div class="join-modal-card" role="dialog" aria-modal="true" aria-labelledby="<?= h($modalId) ?>-title">
            <div class="join-modal-head">
                <div>
                    <p class="muted"><?= th('Join agreement') ?></p>
                    <h2 id="<?= h($modalId) ?>-title"><?= h($equb['name']) ?></h2>
                </div>
                <button class="btn secondary btn-sm" type="button" data-close-join><?= th('Close') ?></button>
            </div>
            <?php if ($open && $error !== ''): ?>
                <p class="banner error" role="alert"><?= h(t($error)) ?></p>
            <?php endif; ?>
            <div class="join-summary">
                <div><span><?= th('First payment') ?></span><strong><?= h($amount) ?></strong></div>
                <div><span><?= th('Frequency') ?></span><strong><?= h(equb_frequency_label((string) $equb['contribution_frequency'])) ?></strong></div>
                <div><span><?= th('Starts') ?></span><strong><?= h(ui_date($equb['start_date'] ?? null)) ?></strong></div>
                <div><span><?= th('Members') ?></span><strong><?= equb_member_count((int) $equb['id']) ?> / <?= (int) $equb['total_members'] ?></strong></div>
            </div>
            <div class="join-agreement">
                <h3><?= th('Equb agreement') ?></h3>
                <p class="muted"><?= h(t('Late penalty: {late}. Admin commission: {commission}.', ['late' => $late, 'commission' => $commission])) ?></p>
                <div class="join-agreement-text" data-agreement-scroll tabindex="0"><?= nl2br(h(join_agreement_text())) ?></div>
                <p class="muted" data-agreement-hint><?= th('Scroll to the end of the agreement before you agree.') ?></p>
            </div>
            <form method="post" class="pay-form">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="equb_id" value="<?= (int) $equb['id'] ?>">
                <p class="muted"><?= h(t('Pay {amount} with Telebirr or CBE, then enter the receipt details. Verify.ET checks the payment before you join.', ['amount' => $amount])) ?></p>
                <div class="pay-methods">
                    <label class="pay-method">
                        <input type="radio" name="payment_method" value="telebirr" required data-pay-method>
                        <img src="../picture/telebirr-logo-495.png" alt="">
                        <span>Telebirr</span>
                    </label>
                    <label class="pay-method">
                        <input type="radio" name="payment_method" value="cbe" required data-pay-method>
                        <img src="../picture/commercial-bank-of-ethiopia-logo-2048.png" alt="">
                        <span>CBE</span>
                    </label>
                </div>
                <p class="muted pay-account-hint" data-pay-hint><?= th('Select Telebirr or CBE to see the receiving account.') ?></p>
                <?php if ($telebirr): ?>
                    <div class="pay-accounts" data-pay-account="telebirr" hidden>
                        <p><strong><?= th('Pay to Telebirr') ?></strong></p>
                        <p><?= h($telebirr['account_number'] ?: $telebirr['account_name']) ?><?= !empty($telebirr['holder_name']) ? ' · ' . h($telebirr['holder_name']) : '' ?></p>
                    </div>
                <?php endif; ?>
                <?php if ($cbe): ?>
                    <div class="pay-accounts" data-pay-account="cbe" hidden>
                        <p><strong><?= th('Pay to CBE') ?></strong></p>
                        <p><?= h($cbe['account_number'] ?: $cbe['account_name']) ?><?= !empty($cbe['holder_name']) ? ' · ' . h($cbe['holder_name']) : '' ?></p>
                    </div>
                <?php endif; ?>
                <label><?= th('Receipt or transaction number') ?></label>
                <input name="reference_no" placeholder="<?= th('Telebirr number or CBE receipt ID') ?>" required data-pay-reference>
                <div data-cbe-suffix hidden>
                    <label><?= th('CBE account last 8 digits') ?> <span class="muted">(<?= th('only for older FT references') ?>)</span></label>
                    <input name="account_suffix" inputmode="numeric" maxlength="8" placeholder="<?= th('Optional') ?>">
                </div>
                <label class="check join-agree-check">
                    <input type="checkbox" name="join_agreement" value="1" required data-agreement-check>
                    <span><?= h(t('I have read this agreement and I agree to join {name}.', ['name' => $equb['name']])) ?></span>
                </label>
                <button class="btn" type="submit"><?= th('Agree, verify payment, and join') ?></button>
            </form>
        </div>
    </div>
    <?php
}

function render_contribution_payment_modal(array $equb, array $state, bool $open = false, string $error = '', bool $autoOpen = false): void
{
    $amount = money_format_minor((int) $equb['contribution_amount']);
    $telebirr = default_paying_account('telebirr');
    $cbe = default_paying_account('cbe');
    $modalId = 'pay-modal-' . (int) $equb['id'];
    $dueLabel = !empty($state['overdue']) ? t('Overdue') : t('Due today');
    ?>
    <div class="join-modal<?= $open ? ' is-open' : '' ?>" id="<?= h($modalId) ?>" <?= $open ? '' : 'hidden' ?><?= $autoOpen ? ' data-auto-open="1"' : '' ?>>
        <div class="join-modal-backdrop" data-close-join></div>
        <div class="join-modal-card" role="dialog" aria-modal="true" aria-labelledby="<?= h($modalId) ?>-title">
            <div class="join-modal-head">
                <div>
                    <p class="muted"><?= th('Contribution payment') ?></p>
                    <h2 id="<?= h($modalId) ?>-title"><?= h($equb['name']) ?></h2>
                </div>
                <button class="btn secondary btn-sm" type="button" data-close-join><?= th('Close') ?></button>
            </div>
            <?php if ($open && $error !== ''): ?>
                <p class="banner error" role="alert"><?= h(t($error)) ?></p>
            <?php endif; ?>
            <div class="join-summary">
                <div><span><?= th('Amount due') ?></span><strong><?= h($amount) ?></strong></div>
                <div><span><?= th('Due date') ?></span><strong><?= h(ui_date($state['due_date'] ?? null)) ?></strong></div>
                <div><span><?= th('Round') ?></span><strong><?= (int) ($state['round'] ?? 1) ?> / <?= (int) ($state['rounds'] ?? 1) ?></strong></div>
                <div><span><?= th('Status') ?></span><strong><?= h($dueLabel) ?></strong></div>
            </div>
            <p><?= h(t('Your {frequency} contribution for {name} is due. Pay {amount} now.', [
                'frequency' => equb_frequency_label((string) $equb['contribution_frequency']),
                'name' => $equb['name'],
                'amount' => $amount,
            ])) ?></p>
            <form method="post" class="pay-form">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="pay_contribution">
                <input type="hidden" name="equb_id" value="<?= (int) $equb['id'] ?>">
                <p class="muted"><?= h(t('Pay {amount} with Telebirr or CBE, then enter the receipt details. Verify.ET checks the payment before it is recorded.', ['amount' => $amount])) ?></p>
                <div class="pay-methods">
                    <label class="pay-method">
                        <input type="radio" name="payment_method" value="telebirr" required data-pay-method>
                        <img src="../picture/telebirr-logo-495.png" alt="">
                        <span>Telebirr</span>
                    </label>
                    <label class="pay-method">
                        <input type="radio" name="payment_method" value="cbe" required data-pay-method>
                        <img src="../picture/commercial-bank-of-ethiopia-logo-2048.png" alt="">
                        <span>CBE</span>
                    </label>
                </div>
                <p class="muted pay-account-hint" data-pay-hint><?= th('Select Telebirr or CBE to see the receiving account.') ?></p>
                <?php if ($telebirr): ?>
                    <div class="pay-accounts" data-pay-account="telebirr" hidden>
                        <p><strong><?= th('Pay to Telebirr') ?></strong></p>
                        <p><?= h($telebirr['account_number'] ?: $telebirr['account_name']) ?><?= !empty($telebirr['holder_name']) ? ' · ' . h($telebirr['holder_name']) : '' ?></p>
                    </div>
                <?php endif; ?>
                <?php if ($cbe): ?>
                    <div class="pay-accounts" data-pay-account="cbe" hidden>
                        <p><strong><?= th('Pay to CBE') ?></strong></p>
                        <p><?= h($cbe['account_number'] ?: $cbe['account_name']) ?><?= !empty($cbe['holder_name']) ? ' · ' . h($cbe['holder_name']) : '' ?></p>
                    </div>
                <?php endif; ?>
                <label><?= th('Receipt or transaction number') ?></label>
                <input name="reference_no" placeholder="<?= th('Telebirr number or CBE receipt ID') ?>" required data-pay-reference>
                <div data-cbe-suffix hidden>
                    <label><?= th('CBE account last 8 digits') ?> <span class="muted">(<?= th('only for older FT references') ?>)</span></label>
                    <input name="account_suffix" inputmode="numeric" maxlength="8" placeholder="<?= th('Optional') ?>">
                </div>
                <button class="btn" type="submit"><?= th('Verify payment') ?></button>
            </form>
        </div>
    </div>
    <?php
}

function render_due_contribution_popups(): void
{
    $member = current_member();
    if (!$member) {
        return;
    }

    $due = member_due_contributions((int) $member['id']);
    if (!$due) {
        return;
    }

    $reopenId = take_contribution_modal_reopen();
    $reopenError = take_contribution_modal_error();
    $first = $due[0];
    ?>
    <section class="due-pay-banner">
        <div>
            <strong><?= th('Contribution due') ?></strong>
            <p><?= h(t('Pay {amount} for {name} now.', ['amount' => money_format_minor((int) $first['contribution_amount']), 'name' => $first['name']])) ?></p>
        </div>
        <button class="btn" type="button" data-open-join="pay-modal-<?= (int) $first['id'] ?>"><?= th('Pay contribution') ?></button>
    </section>
    <?php
    foreach ($due as $index => $equb) {
        $open = $reopenId === (int) $equb['id'];
        render_contribution_payment_modal(
            $equb,
            $equb['due_state'],
            $open,
            $open ? $reopenError : '',
            $index === 0
        );
    }
}
