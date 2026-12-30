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

$flow = $_SESSION['otp_flow'] ?? null;
$otp = preg_replace('/\D+/', '', (string) ($input['otp'] ?? '')) ?? '';

if (!$flow || empty($flow['purpose'])) {
    json_response(['ok' => false, 'message' => 'Start again from the login or registration page.'], 400);
}

if (($flow['purpose'] ?? '') === 'login') {
    if (!is_valid_login_otp($otp)) {
        json_response(['ok' => false, 'message' => 'Enter the 6-digit OTP.'], 422);
    }
} elseif (!is_valid_otp($otp)) {
    json_response(['ok' => false, 'message' => 'Enter the 6-digit OTP.'], 422);
}

if (($flow['purpose'] ?? '') === 'login') {
    $result = login_otp_verify($otp);
    if (empty($result['ok'])) {
        record_login('member', isset($flow['member_id']) ? (int) $flow['member_id'] : null, mask_phone((string) ($flow['phone'] ?? '')), false);
        json_response(['ok' => false, 'message' => $result['message']], 401);
    }

    $member = $result['member'];
    session_login_member((int) $member['id']);

    db()->prepare('UPDATE members SET last_login_at = ? WHERE id = ?')->execute([date('c'), $member['id']]);
    record_login('member', (int) $member['id'], mask_phone((string) ($member['phone'] ?? '')), true);
    activity_log((int) $member['id'], 'login', 'Member logged in with phone OTP');
    json_response(['ok' => true, 'message' => 'Logged in.', 'redirect' => 'app/index.php']);
}

if (empty($flow['session_id']) || empty($flow['fan'])) {
    json_response(['ok' => false, 'message' => 'Start again with your Fayda FAN.'], 400);
}

$result = fayda_verify_session($flow['session_id'], $otp, $flow['fan']);
if (empty($result['ok'])) {
    json_response(['ok' => false, 'message' => $result['message']], 401);
}

$profile = $result['profile'];
$minAge = (int) setting('min_age', '18');

if ($profile['age'] === null) {
    json_response(['ok' => false, 'message' => 'Could not confirm age from Fayda. Registration needs a date of birth.'], 422);
}
if ($profile['age'] < $minAge) {
    json_response(['ok' => false, 'message' => 'You must be 18 or older to register.'], 403);
}
if (!is_valid_login_phone((string) ($profile['phone'] ?? ''))) {
    json_response(['ok' => false, 'message' => 'Fayda did not return a valid phone number. Login uses that phone, so registration cannot continue.'], 422);
}
if (phone_is_registered((string) $profile['phone'])) {
    json_response(['ok' => false, 'message' => 'This phone number is already registered. Please log in.'], 409);
}

$_SESSION['pending_profile'] = $profile;
unset($_SESSION['face_check']);
json_response([
    'ok' => true,
    'message' => 'Fayda details retrieved.',
    'profile' => [
        'fan' => format_fan($profile['fan']),
        'full_name' => $profile['full_name'],
        'full_name_am' => $profile['full_name_am'],
        'phone' => $profile['phone'],
        'address' => $profile['address'],
        'dob' => $profile['dob'],
        'age' => $profile['age'],
        'gender' => $profile['gender'],
        'needs_face_check' => true,
        'has_photo' => $profile['photo'] !== '',
        'photo' => $profile['photo'] !== '' ? ('data:image/jpeg;base64,' . preg_replace('#^data:image/\w+;base64,#', '', $profile['photo'])) : '',
    ],
]);
