<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

function geezsms_token(): string
{
    $token = trim((string) setting('geezsms_token', ''));
    if ($token !== '') {
        return geezsms_extract_token($token);
    }

    $row = db()->query("SELECT api_key FROM integrations WHERE provider = 'geezsms' LIMIT 1")->fetch();
    return geezsms_extract_token((string) ($row['api_key'] ?? ''));
}

function geezsms_extract_token(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if (str_contains($value, 'token=')) {
        $query = parse_url($value, PHP_URL_QUERY);
        parse_str((string) $query, $params);
        if (!empty($params['token'])) {
            return trim((string) $params['token']);
        }
    }

    return $value;
}

function geezsms_shortcode_id(): string
{
    return trim((string) setting('geezsms_shortcode_id', ''));
}

function geezsms_base_url(): string
{
    return rtrim((string) setting('geezsms_api_base', 'https://api.geezsms.com/api/v1'), '/') ?: 'https://api.geezsms.com/api/v1';
}

function geezsms_normalize_phone(?string $phone): string
{
    return normalize_phone($phone);
}

function geezsms_enabled(string $channel = 'notify_sms'): bool
{
    if ($channel !== 'auth') {
        if (setting('notify_sms', '1') !== '1') {
            return false;
        }
        if ($channel !== 'notify_sms' && setting($channel, '1') !== '1') {
            return false;
        }
    }

    return geezsms_token() !== '';
}

function geezsms_curl_options(): array
{
    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    $caBundle = dirname(__DIR__) . '/cacert.pem';
    if (is_file($caBundle)) {
        $options[CURLOPT_CAINFO] = $caBundle;
    }

    return $options;
}

function geezsms_parse_response($body, int $status, string $error = ''): array
{
    if ($body === false) {
        return ['ok' => false, '_ok' => false, '_status' => 0, 'message' => 'Could not reach GeezSMS. ' . $error];
    }

    $json = json_decode((string) $body, true);
    if (!is_array($json)) {
        $json = ['raw' => (string) $body];
    }

    $ok = $status >= 200 && $status < 300;
    if (!empty($json['error'])) {
        $ok = false;
    }
    if (isset($json['status']) && $json['status'] === false) {
        $ok = false;
    }
    if (isset($json['message_status']) && strtolower((string) $json['message_status']) === 'failed') {
        $ok = false;
    }

    $json['_status'] = $status;
    $json['_ok'] = $ok;
    if (empty($json['message']) && empty($json['msg'])) {
        $json['message'] = $ok ? 'GeezSMS accepted the request.' : 'GeezSMS request failed.';
    }

    return $json;
}

function geezsms_request(string $path, array $fields): array
{
    $token = geezsms_token();
    if ($token === '') {
        return ['ok' => false, '_ok' => false, 'message' => 'GeezSMS token is missing. Add it in Admin → API Integrations.'];
    }

    $fields['token'] = $token;
    $ch = curl_init(geezsms_base_url() . $path);
    $options = geezsms_curl_options();
    $options[CURLOPT_POST] = true;
    $options[CURLOPT_POSTFIELDS] = $fields;
    curl_setopt_array($ch, $options);
    $body = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = geezsms_parse_response($body, $status, $error);
    if (!empty($result['_ok']) || !in_array($status, [404, 405], true)) {
        return $result;
    }

    $ch = curl_init(geezsms_base_url() . $path . '?' . http_build_query($fields));
    $options = geezsms_curl_options();
    curl_setopt_array($ch, $options);
    $body = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return geezsms_parse_response($body, $status, $error);
}

function geezsms_log(?int $memberId, string $phone, string $event, string $message, string $status, string $detail = ''): void
{
    try {
        db()->prepare('INSERT INTO sms_logs (member_id, phone, event, message, status, detail, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$memberId, $phone, $event, $message, $status, $detail, date('c')]);
    } catch (Throwable $e) {
        // SMS logging must never block registration, joining, or payouts.
    }
}

function sms_run(callable $callback): void
{
    try {
        $callback();
    } catch (Throwable $e) {
        geezsms_log(null, '', 'sms_error', 'SMS helper failed', 'failed', $e->getMessage());
    }
}

function geezsms_send(?int $memberId, ?string $phone, string $message, string $event, string $channel = 'notify_sms'): array
{
    $message = trim($message);
    if (mb_strlen($message, 'UTF-8') > 334) {
        $message = mb_substr($message, 0, 334, 'UTF-8');
    }

    $normalized = geezsms_normalize_phone($phone);
    if (!geezsms_enabled($channel)) {
        geezsms_log($memberId, $normalized !== '' ? $normalized : (string) $phone, $event, $message, 'skipped', 'SMS is off or GeezSMS token is missing.');
        return ['ok' => false, 'skipped' => true, 'message' => 'SMS is off or GeezSMS token is missing.'];
    }
    if ($normalized === '' || !(str_starts_with($normalized, '2519') || str_starts_with($normalized, '2517'))) {
        geezsms_log($memberId, (string) $phone, $event, $message, 'failed', 'Member phone number is missing or invalid.');
        return ['ok' => false, 'message' => 'Member phone number is missing or invalid.'];
    }

    $fields = [
        'phone' => $normalized,
        'msg' => $message,
    ];
    $shortcode = geezsms_shortcode_id();
    if ($shortcode !== '') {
        $fields['shortcode_id'] = $shortcode;
    }

    $result = geezsms_request('/sms/send', $fields);
    $ok = !empty($result['_ok']) && (($result['error'] ?? false) !== true) && (($result['status'] ?? true) !== false);
    $detail = trim((string) ($result['message'] ?? $result['msg'] ?? $result['log'] ?? ''));
    geezsms_log(
        $memberId,
        $normalized,
        $event,
        $event === 'login_otp' ? 'Login OTP' : $message,
        $ok ? 'sent' : 'failed',
        $detail
    );

    return [
        'ok' => $ok,
        'message' => $ok ? 'SMS sent.' : geezsms_public_error($detail),
        'response' => $result,
    ];
}

function geezsms_public_error(string $detail): string
{
    $detail = trim($detail);
    if ($detail === '') {
        return 'Could not send SMS.';
    }
    if (stripos($detail, 'verification code') !== false || stripos($detail, 'required context') !== false) {
        return 'Could not send the login OTP. Try again.';
    }

    return preg_replace('/\b\d{4,}\b/', '****', $detail) ?: 'Could not send SMS.';
}

function geezsms_otp_message(string $otp): string
{
    $otp = preg_replace('/\D+/', '', $otp) ?? '';

    return 'Your Yegna Hub verification code for Digital Equb login is ' . $otp . '. Please use this code to verify. If you did not request this, please ignore this message.';
}

function geezsms_otp_code_from_response(array $result): string
{
    $candidates = [
        $result['code'] ?? '',
        is_array($result['data'] ?? null) ? ($result['data']['code'] ?? '') : '',
    ];
    foreach ($candidates as $candidate) {
        $digits = preg_replace('/\D+/', '', (string) $candidate) ?? '';
        if (preg_match('/^\d{4,6}$/', $digits)) {
            return $digits;
        }
    }

    return '';
}

function geezsms_send_otp(?int $memberId, ?string $phone): array
{
    $normalized = geezsms_normalize_phone($phone);
    if (!geezsms_enabled('auth')) {
        geezsms_log($memberId, $normalized !== '' ? $normalized : (string) $phone, 'login_otp', 'Login OTP', 'skipped', 'SMS is off or GeezSMS token is missing.');
        return ['ok' => false, 'message' => 'SMS is off or GeezSMS token is missing.'];
    }
    if ($normalized === '' || !(str_starts_with($normalized, '2519') || str_starts_with($normalized, '2517'))) {
        geezsms_log($memberId, (string) $phone, 'login_otp', 'Login OTP', 'failed', 'Member phone number is missing or invalid.');
        return ['ok' => false, 'message' => 'Member phone number is missing or invalid.'];
    }

    $fields = ['phone' => $normalized];
    $shortcode = geezsms_shortcode_id();
    if ($shortcode !== '') {
        $fields['shortcode_id'] = $shortcode;
    }

    $result = geezsms_request('/sms/otp', $fields);
    $code = geezsms_otp_code_from_response($result);
    $ok = !empty($result['_ok']) && empty($result['error']) && $code !== '';
    $detail = trim((string) ($result['msg'] ?? $result['message'] ?? $result['log'] ?? ''));
    geezsms_log(
        $memberId,
        $normalized,
        'login_otp',
        'Login OTP',
        $ok ? 'sent' : 'failed',
        $ok ? 'GeezSMS OTP sent.' : ($detail !== '' ? $detail : 'GeezSMS OTP request failed.')
    );

    return [
        'ok' => $ok,
        'code' => $ok ? $code : '',
        'message' => $ok ? 'OTP sent to your phone.' : 'Could not send the login OTP. Try again.',
    ];
}

function geezsms_member_phone(int $memberId): array
{
    $stmt = db()->prepare('SELECT id, full_name, phone FROM members WHERE id = ?');
    $stmt->execute([$memberId]);
    $row = $stmt->fetch();

    return $row ?: ['id' => $memberId, 'full_name' => 'Member', 'phone' => ''];
}

function login_otp_start(array $member): array
{
    $phone = (string) ($member['phone'] ?? '');
    if (!is_valid_login_phone($phone)) {
        return ['ok' => false, 'message' => 'This account has no valid phone number. Contact the administrator.'];
    }

    $lastSent = (int) ($_SESSION['otp_flow']['sent_at'] ?? 0);
    if ($lastSent > 0 && (time() - $lastSent) < 30 && ($_SESSION['otp_flow']['purpose'] ?? '') === 'login') {
        return ['ok' => false, 'message' => 'Wait a few seconds before requesting another OTP.'];
    }

    $otp = (string) random_int(100000, 999999);
    if (setting('demo_mode') === '1') {
        $otp = '123456';
        $sent = ['ok' => true, 'message' => 'Demo OTP sent. Use 123456.'];
    } else {
        $sent = geezsms_send(
            (int) $member['id'],
            $phone,
            geezsms_otp_message($otp),
            'login_otp',
            'auth'
        );
        if (empty($sent['ok'])) {
            return ['ok' => false, 'message' => 'Could not send the login OTP. Try again.'];
        }
        $sent['message'] = 'OTP sent to your phone.';
    }

    $_SESSION['otp_flow'] = [
        'purpose' => 'login',
        'member_id' => (int) $member['id'],
        'phone' => normalize_phone($phone),
        'otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
        'expires_at' => time() + 300,
        'attempts' => 0,
        'sent_at' => time(),
    ];
    unset($_SESSION['pending_profile']);

    return ['ok' => true, 'message' => $sent['message']];
}

function login_otp_verify(string $otp): array
{
    $flow = $_SESSION['otp_flow'] ?? null;
    if (!$flow || ($flow['purpose'] ?? '') !== 'login' || empty($flow['member_id']) || empty($flow['otp_hash'])) {
        return ['ok' => false, 'message' => 'Start again with your phone number.'];
    }
    if ((int) ($flow['expires_at'] ?? 0) < time()) {
        unset($_SESSION['otp_flow']);
        return ['ok' => false, 'message' => 'That OTP has expired. Request a new code.'];
    }
    if ((int) ($flow['attempts'] ?? 0) >= 5) {
        unset($_SESSION['otp_flow']);
        return ['ok' => false, 'message' => 'Too many incorrect OTP attempts. Request a new code.'];
    }

    $_SESSION['otp_flow']['attempts'] = (int) ($flow['attempts'] ?? 0) + 1;
    if (!password_verify($otp, (string) $flow['otp_hash'])) {
        return ['ok' => false, 'message' => 'Invalid OTP. Try again.'];
    }

    $stmt = db()->prepare('SELECT * FROM members WHERE id = ? AND deleted_at IS NULL');
    $stmt->execute([(int) $flow['member_id']]);
    $member = $stmt->fetch();
    if (!$member) {
        unset($_SESSION['otp_flow']);
        return ['ok' => false, 'message' => 'No account found for this phone number.'];
    }
    if (($member['status'] ?? '') !== 'active') {
        unset($_SESSION['otp_flow']);
        return ['ok' => false, 'message' => 'This account is suspended. Contact the administrator.'];
    }

    return ['ok' => true, 'member' => $member];
}

function sms_notify_registration(int $memberId): void
{
    sms_run(function () use ($memberId): void {
        $member = geezsms_member_phone($memberId);
        $name = trim((string) $member['full_name']) ?: 'Member';
        geezsms_send($memberId, (string) $member['phone'], 'Welcome to Digital Equb, ' . $name . '. Your account is ready.', 'register');
    });
}

function sms_notify_join(array $equb, int $memberId): void
{
    sms_run(function () use ($equb, $memberId): void {
        $member = geezsms_member_phone($memberId);
        $amount = money_format_minor((int) $equb['contribution_amount']);
        geezsms_send(
            $memberId,
            (string) $member['phone'],
            'You joined ' . $equb['name'] . '. First contribution of ' . $amount . ' was recorded.',
            'join_equb',
            'notify_equb'
        );
    });
}

function sms_notify_contribution(array $equb, int $memberId): void
{
    sms_run(function () use ($equb, $memberId): void {
        $member = geezsms_member_phone($memberId);
        geezsms_send(
            $memberId,
            (string) $member['phone'],
            'Digital Equb: ' . money_format_minor((int) $equb['contribution_amount']) . ' contribution for ' . $equb['name'] . ' was recorded.',
            'contribution',
            'notify_payment'
        );
    });
}

function sms_notify_late_fee(array $equb, int $memberId, int $fee): void
{
    sms_run(function () use ($equb, $memberId, $fee): void {
        $member = geezsms_member_phone($memberId);
        geezsms_send(
            $memberId,
            (string) $member['phone'],
            'Digital Equb: late penalty of ' . money_format_minor($fee) . ' was added for ' . $equb['name'] . '.',
            'late_fee',
            'notify_payment'
        );
    });
}

function sms_notify_payout(array $equb, int $memberId, int $amount): void
{
    sms_run(function () use ($equb, $memberId, $amount): void {
        $member = geezsms_member_phone($memberId);
        geezsms_send(
            $memberId,
            (string) $member['phone'],
            'Digital Equb: payout of ' . money_format_minor($amount) . ' for ' . $equb['name'] . ' was recorded.',
            'payout',
            'notify_payout'
        );
    });
}

function sms_notify_equb_canceled(array $equb): void
{
    sms_run(function () use ($equb): void {
        $stmt = db()->prepare('SELECT m.id, m.phone FROM equb_members em JOIN members m ON m.id = em.member_id WHERE em.equb_id = ? AND m.deleted_at IS NULL');
        $stmt->execute([(int) $equb['id']]);
        foreach ($stmt->fetchAll() as $member) {
            geezsms_send((int) $member['id'], (string) $member['phone'], 'Digital Equb: ' . $equb['name'] . ' was canceled. Contact support for refunds.', 'equb_canceled', 'notify_equb');
        }
    });
}

function sms_notify_equb_activated(array $equb): void
{
    sms_run(function () use ($equb): void {
        $stmt = db()->prepare('SELECT m.id, m.phone FROM equb_members em JOIN members m ON m.id = em.member_id WHERE em.equb_id = ? AND m.deleted_at IS NULL');
        $stmt->execute([(int) $equb['id']]);
        foreach ($stmt->fetchAll() as $member) {
            geezsms_send((int) $member['id'], (string) $member['phone'], 'Digital Equb: ' . $equb['name'] . ' is now active.', 'equb_activated', 'notify_equb');
        }
    });
}

function sms_send_deadline_reminders(): array
{
    $sent = 0;
    $skipped = 0;
    try {
        $equbs = db()->query("SELECT * FROM equbs WHERE status IN ('upcoming','active')")->fetchAll();
        foreach ($equbs as $equb) {
            $members = db()->prepare('SELECT m.id, m.phone, em.joined_at FROM equb_members em JOIN members m ON m.id = em.member_id WHERE em.equb_id = ? AND m.deleted_at IS NULL AND m.status = ?');
            $members->execute([(int) $equb['id'], 'active']);
            foreach ($members->fetchAll() as $member) {
                $paidCount = member_paid_contribution_count((int) $equb['id'], (int) $member['id']);
                $due = equb_next_due_date($equb, (string) $member['joined_at'], $paidCount);
                if ($due === '' || date('Y-m-d') < $due) {
                    $skipped++;
                    continue;
                }
                $result = geezsms_send(
                    (int) $member['id'],
                    (string) $member['phone'],
                    'Digital Equb reminder: pay ' . money_format_minor((int) $equb['contribution_amount']) . ' for ' . $equb['name'] . ' by ' . $due . '.',
                    'deadline',
                    'notify_deadline'
                );
                if (!empty($result['ok'])) {
                    $sent++;
                } else {
                    $skipped++;
                }
            }
        }
    } catch (Throwable $e) {
        geezsms_log(null, '', 'deadline', 'Deadline reminder run failed', 'failed', $e->getMessage());
    }

    return ['sent' => $sent, 'skipped' => $skipped];
}

function equb_draw_winner(array $equb): array
{
    if (($equb['status'] ?? '') !== 'active') {
        throw new RuntimeException('Draw a winner only after the Equb is active.');
    }

    db()->exec('BEGIN IMMEDIATE');
    try {
        $completedDraws = count(equb_draws_for((int) $equb['id']));
        if (!equb_payout_draw_open($equb, $completedDraws)) {
            $draws = equb_draws_for((int) $equb['id']);
            $latest = $draws ? $draws[array_key_last($draws)] : null;
            if ($latest && substr((string) $latest['drawn_at'], 0, 10) === date('Y-m-d')) {
                db()->exec('COMMIT');
                return [
                    'id' => (int) $latest['member_id'],
                    'full_name' => (string) $latest['full_name'],
                    'phone' => '',
                    'already_drawn' => true,
                ];
            }
            throw new RuntimeException(equb_draw_lock_reason($equb, $completedDraws));
        }

        $stmt = db()->prepare("
            SELECT m.id, m.full_name, m.phone
            FROM equb_members em
            JOIN members m ON m.id = em.member_id
            WHERE em.equb_id = ?
              AND m.deleted_at IS NULL
              AND m.id NOT IN (SELECT member_id FROM equb_draws WHERE equb_id = ?)
            ORDER BY em.id
        ");
        $stmt->execute([(int) $equb['id'], (int) $equb['id']]);
        $eligible = $stmt->fetchAll();
        if (!$eligible) {
            throw new RuntimeException('Every member in this Equb has already been drawn.');
        }

        $winner = $eligible[random_int(0, count($eligible) - 1)];
        $drawnBy = !empty($_SESSION['admin_id'])
            ? 'admin:' . (int) $_SESSION['admin_id']
            : 'auto';
        db()->prepare('INSERT INTO equb_draws (equb_id, member_id, drawn_at, drawn_by) VALUES (?, ?, ?, ?)')
            ->execute([(int) $equb['id'], (int) $winner['id'], date('c'), $drawnBy]);
        db()->exec('COMMIT');
    } catch (Throwable $e) {
        db()->exec('ROLLBACK');
        throw $e;
    }

    sms_run(function () use ($equb, $winner): void {
        geezsms_send(
            (int) $winner['id'],
            (string) $winner['phone'],
            'Congratulations ' . $winner['full_name'] . '. You were drawn for ' . $equb['name'] . '. Your payout will follow.',
            'draw_winner',
            'notify_payout'
        );

        $others = db()->prepare('SELECT m.id, m.phone FROM equb_members em JOIN members m ON m.id = em.member_id WHERE em.equb_id = ? AND m.id != ? AND m.deleted_at IS NULL');
        $others->execute([(int) $equb['id'], (int) $winner['id']]);
        foreach ($others->fetchAll() as $member) {
            geezsms_send(
                (int) $member['id'],
                (string) $member['phone'],
                $winner['full_name'] . ' was drawn for ' . $equb['name'] . '.',
                'draw_notice',
                'notify_equb'
            );
        }
    });

    activity_log((int) $winner['id'], 'equb_draw', 'Drawn for ' . $equb['name']);
    audit_log('equb_draw', 'equb', (int) $equb['id'], 'Winner member ' . (int) $winner['id']);

    return $winner;
}

function equb_draws_for(int $equbId): array
{
    $stmt = db()->prepare('SELECT d.*, m.full_name FROM equb_draws d JOIN members m ON m.id = d.member_id WHERE d.equb_id = ? ORDER BY d.id');
    $stmt->execute([$equbId]);

    return $stmt->fetchAll();
}

function geezsms_test_connection(): array
{
    if (geezsms_token() === '') {
        return ['ok' => false, 'message' => 'Add the GeezSMS token first.'];
    }

    $ch = curl_init(geezsms_base_url() . '/balance?token=' . rawurlencode(geezsms_token()));
    curl_setopt_array($ch, geezsms_curl_options());
    $body = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = geezsms_parse_response($body, $status, $error);
    if ($status === 401 || $status === 403) {
        return ['ok' => false, 'message' => 'GeezSMS rejected the token.'];
    }
    if (!empty($result['_ok'])) {
        $available = $result['available'] ?? $result['balance'] ?? $result['data']['available'] ?? null;
        $units = $result['smsUnits'] ?? $result['sms_units'] ?? $result['data']['smsUnits'] ?? null;
        $message = 'GeezSMS accepted the token.';
        if ($available !== null || $units !== null) {
            $message = 'GeezSMS is connected.';
            if ($available !== null) {
                $message .= ' Balance: ' . $available . ' ETB.';
            }
            if ($units !== null) {
                $message .= ' SMS units: ' . $units . '.';
            }
        }
        return ['ok' => true, 'message' => $message];
    }

    $ch = curl_init('https://api.geezsms.com/api/v1/sms/send');
    curl_setopt_array($ch, geezsms_curl_options() + [CURLOPT_NOBODY => true, CURLOPT_TIMEOUT => 15]);
    $reachable = curl_exec($ch) !== false;
    curl_close($ch);

    if ($reachable) {
        return ['ok' => true, 'message' => 'GeezSMS token is stored and the API is reachable. Send a test SMS to confirm delivery.'];
    }

    return ['ok' => false, 'message' => (string) ($result['message'] ?? 'Could not reach GeezSMS.')];
}
