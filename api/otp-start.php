<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed.'], 405);
}

$input = json_input();
if (!csrf_check($input['csrf'] ?? null)) {
    json_response(['ok' => false, 'message' => 'Session expired. Refresh the page and try again.'], 419);
}

$fan = normalize_fan((string) ($input['fan'] ?? ''));
$purpose = ($input['purpose'] ?? '') === 'login' ? 'login' : 'register';

if (!is_valid_fan($fan)) {
    json_response(['ok' => false, 'message' => 'Enter your 16-digit Fayda FAN.'], 422);
}

$existing = find_member_by_fan($fan);

if ($purpose === 'register' && $existing) {
    json_response(['ok' => false, 'message' => 'This Fayda FAN is already registered. Please log in.'], 409);
}

if ($purpose === 'login' && !$existing) {
    json_response(['ok' => false, 'message' => 'No account found for this FAN. Create an account first.'], 404);
}

if ($purpose === 'login' && $existing['status'] !== 'active') {
    json_response(['ok' => false, 'message' => 'This account is suspended. Contact the administrator.'], 403);
}

$result = fayda_start_session($fan);
if (empty($result['ok'])) {
    json_response(['ok' => false, 'message' => $result['message']], 502);
}

$_SESSION['otp_flow'] = [
    'fan' => $fan,
    'purpose' => $purpose,
    'session_id' => $result['session_id'],
    'started_at' => time(),
];
unset($_SESSION['pending_profile']);

json_response([
    'ok' => true,
    'message' => $result['message'],
    'fan' => format_fan($fan),
]);
