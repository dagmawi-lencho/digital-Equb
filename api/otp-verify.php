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

$flow = $_SESSION['otp_flow'] ?? null;
$otp = preg_replace('/\D+/', '', (string) ($input['otp'] ?? '')) ?? '';

if (!$flow || empty($flow['session_id']) || empty($flow['fan'])) {
    json_response(['ok' => false, 'message' => 'Start again with your Fayda FAN.'], 400);
}

if (!is_valid_otp($otp)) {
    json_response(['ok' => false, 'message' => 'Enter the 6-digit OTP.'], 422);
}

$result = fayda_verify_session($flow['session_id'], $otp, $flow['fan']);
if (empty($result['ok'])) {
    json_response(['ok' => false, 'message' => $result['message']], 401);
}

$profile = $result['profile'];
$minAge = (int) setting('min_age', '18');

if ($flow['purpose'] === 'register') {
    if ($profile['age'] === null) {
        json_response(['ok' => false, 'message' => 'Could not confirm age from Fayda. Registration needs a date of birth.'], 422);
    }
    if ($profile['age'] < $minAge) {
        json_response(['ok' => false, 'message' => 'You must be 18 or older to register.'], 403);
    }

    $_SESSION['pending_profile'] = $profile;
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
            'has_photo' => $profile['photo'] !== '',
            'photo' => $profile['photo'] !== '' ? ('data:image/jpeg;base64,' . preg_replace('#^data:image/\w+;base64,#', '', $profile['photo'])) : '',
        ],
    ]);
}

$member = find_member_by_fan($flow['fan']);
if (!$member) {
    json_response(['ok' => false, 'message' => 'No account found for this FAN.'], 404);
}

$_SESSION['member_id'] = (int) $member['id'];
unset($_SESSION['otp_flow'], $_SESSION['pending_profile']);

$stmt = db()->prepare('UPDATE members SET last_login_at = ? WHERE id = ?');
$stmt->execute([date('c'), $member['id']]);

json_response(['ok' => true, 'message' => 'Logged in.', 'redirect' => 'member.php']);
