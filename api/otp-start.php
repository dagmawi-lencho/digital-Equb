<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

$input = json_input();
if (!csrf_check($input['csrf'] ?? null)) {
    json_response(['ok' => false, 'message' => 'Session expired. Refresh the page and try again.'], 419);
}

$purpose = ($input['purpose'] ?? '') === 'login' ? 'login' : 'register';

if ($purpose === 'login') {
    $phone = normalize_phone((string) ($input['phone'] ?? ''));
    if (!is_valid_login_phone($phone)) {
        json_response(['ok' => false, 'message' => 'Enter the phone number on your Digital Equb account.'], 422);
    }

    $member = find_member_by_phone($phone);
    if (!$member) {
        record_login('member', null, mask_phone($phone), false);
        json_response(['ok' => false, 'message' => 'No account found for this phone number. Create an account first.'], 404);
    }
    if (($member['status'] ?? '') !== 'active') {
        record_login('member', (int) $member['id'], mask_phone($phone), false);
        json_response(['ok' => false, 'message' => 'This account is suspended. Contact the administrator.'], 403);
    }

    $result = login_otp_start($member);
    if (empty($result['ok'])) {
        json_response(['ok' => false, 'message' => $result['message']], 502);
    }

    json_response([
        'ok' => true,
        'message' => $result['message'],
        'phone' => mask_phone($phone),
    ]);
}

$fan = normalize_fan((string) ($input['fan'] ?? ''));
if (!is_valid_fan($fan)) {
    json_response(['ok' => false, 'message' => 'Enter your 16-digit Fayda FAN.'], 422);
}

$existing = find_member_by_fan($fan);
if ($existing) {
    json_response(['ok' => false, 'message' => 'This Fayda FAN is already registered. Please log in.'], 409);
}

$result = fayda_start_session($fan);
if (empty($result['ok'])) {
    json_response(['ok' => false, 'message' => $result['message']], 502);
}

$_SESSION['otp_flow'] = [
    'fan' => $fan,
    'purpose' => 'register',
    'session_id' => $result['session_id'],
    'started_at' => time(),
];
unset($_SESSION['pending_profile']);

json_response([
    'ok' => true,
    'message' => $result['message'],
    'fan' => format_fan($fan),
]);
