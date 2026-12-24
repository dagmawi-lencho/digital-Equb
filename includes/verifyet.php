<?php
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

function paying_accounts_for(string $bank): array
{
    $rows = db()->query("SELECT * FROM accounts WHERE kind = 'paying' AND status = 'active' ORDER BY is_default DESC, id DESC")->fetchAll();
    $matched = [];
    foreach ($rows as $row) {
        $haystack = strtolower(($row['institution'] ?? '') . ' ' . ($row['provider'] ?? '') . ' ' . ($row['account_name'] ?? ''));
        if ($bank === 'telebirr' && str_contains($haystack, 'tele')) {
            $matched[] = $row;
        } elseif ($bank === 'cbe' && (str_contains($haystack, 'cbe') || str_contains($haystack, 'commercial'))) {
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

function verify_join_payment(array $equb, int $memberId, string $method, string $reference, string $accountSuffix = ''): array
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

    $already = (int) query_value('SELECT COUNT(*) FROM equb_members WHERE equb_id = ? AND member_id = ?', [(int) $equb['id'], $memberId]);
    if ($already) {
        throw new RuntimeException('You already joined this Equb.');
    }
    if (equb_member_count((int) $equb['id']) >= (int) $equb['total_members']) {
        throw new RuntimeException('This Equb has no remaining membership slots.');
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
    $idempotency = 'equb-join-' . (int) $equb['id'] . '-' . $memberId . '-' . substr(hash('sha256', $bank . '|' . $reference), 0, 24);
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
        throw new RuntimeException('The verified amount is ' . money_format_minor($paidMinor) . '. This Equb requires ' . money_format_minor($dueMinor) . '.');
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

function join_equb_with_verified_payment(array $equb, int $memberId, string $method, string $reference, string $accountSuffix = ''): void
{
    $verified = verify_join_payment($equb, $memberId, $method, $reference, $accountSuffix);
    join_equb_member($equb, $memberId, $verified['bank'], $verified['reference'], 'successful');
    activity_log($memberId, 'join_equb', 'Joined ' . $equb['name'] . ' after Verify.ET confirmed ' . $verified['bank'] . ' ' . $verified['reference']);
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
    ?>
    <button class="btn" type="button" data-open-join="join-modal-<?= (int) $equb['id'] ?>">Join Equb</button>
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
                    <p class="muted">Join agreement</p>
                    <h2 id="<?= h($modalId) ?>-title"><?= h($equb['name']) ?></h2>
                </div>
                <button class="btn secondary btn-sm" type="button" data-close-join>Close</button>
            </div>
            <?php if ($open && $error !== ''): ?>
                <p class="banner error" role="alert"><?= h($error) ?></p>
            <?php endif; ?>
            <div class="join-summary">
                <div><span>First payment</span><strong><?= h($amount) ?></strong></div>
                <div><span>Frequency</span><strong><?= h(equb_frequency_label((string) $equb['contribution_frequency'])) ?></strong></div>
                <div><span>Starts</span><strong><?= h(ui_date($equb['start_date'] ?? null)) ?></strong></div>
                <div><span>Members</span><strong><?= equb_member_count((int) $equb['id']) ?> / <?= (int) $equb['total_members'] ?></strong></div>
            </div>
            <div class="join-agreement">
                <h3>Equb agreement</h3>
                <ul>
                    <li>I will pay the first contribution of <?= h($amount) ?> now with Telebirr or CBE.</li>
                    <li>I will pay the remaining <?= h(equb_frequency_label((string) $equb['contribution_frequency'])) ?> contributions on schedule.</li>
                    <li>Late penalty: <?= h($late) ?>. Admin commission: <?= h($commission) ?>.</li>
                    <li>I agree to the <a href="../term.html" target="_blank" rel="noopener">Terms and Conditions</a> and <a href="../privacy.html" target="_blank" rel="noopener">Privacy Policy</a>.</li>
                </ul>
            </div>
            <form method="post" class="pay-form">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="equb_id" value="<?= (int) $equb['id'] ?>">
                <p class="muted">Pay <?= h($amount) ?> with Telebirr or CBE, then enter the receipt details. Verify.ET checks the payment before you join.</p>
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
                <p class="muted pay-account-hint" data-pay-hint>Select Telebirr or CBE to see the receiving account.</p>
                <?php if ($telebirr): ?>
                    <div class="pay-accounts" data-pay-account="telebirr" hidden>
                        <p><strong>Pay to Telebirr</strong></p>
                        <p><?= h($telebirr['account_number'] ?: $telebirr['account_name']) ?><?= !empty($telebirr['holder_name']) ? ' · ' . h($telebirr['holder_name']) : '' ?></p>
                    </div>
                <?php endif; ?>
                <?php if ($cbe): ?>
                    <div class="pay-accounts" data-pay-account="cbe" hidden>
                        <p><strong>Pay to CBE</strong></p>
                        <p><?= h($cbe['account_number'] ?: $cbe['account_name']) ?><?= !empty($cbe['holder_name']) ? ' · ' . h($cbe['holder_name']) : '' ?></p>
                    </div>
                <?php endif; ?>
                <label>Receipt or transaction number</label>
                <input name="reference_no" placeholder="Telebirr number or CBE receipt ID" required data-pay-reference>
                <div data-cbe-suffix hidden>
                    <label>CBE account last 8 digits <span class="muted">(only for older FT references)</span></label>
                    <input name="account_suffix" inputmode="numeric" maxlength="8" placeholder="Optional">
                </div>
                <label class="check join-agree-check">
                    <input type="checkbox" name="join_agreement" value="1" required>
                    <span>I have read this agreement and I agree to join <?= h($equb['name']) ?>.</span>
                </label>
                <button class="btn" type="submit">Agree, verify payment, and join</button>
            </form>
        </div>
    </div>
    <?php
}
