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

$profile = $_SESSION['pending_profile'] ?? null;
if (!$profile || empty($profile['fan'])) {
    json_response(['ok' => false, 'message' => 'Verify your Fayda OTP first.'], 400);
}

if (!face_check_passed($profile)) {
    json_response(['ok' => false, 'message' => 'Complete live face verification before creating the account.'], 403);
}

if (find_member_by_fan($profile['fan'])) {
    json_response(['ok' => false, 'message' => 'This Fayda FAN is already registered. Please log in.'], 409);
}

$minAge = (int) setting('min_age', '18');
if (($profile['age'] ?? 0) < $minAge) {
    json_response(['ok' => false, 'message' => 'You must be 18 or older to register.'], 403);
}

if (!is_valid_login_phone((string) ($profile['phone'] ?? ''))) {
    json_response(['ok' => false, 'message' => 'A valid phone number is required so you can log in later.'], 422);
}

if (phone_is_registered((string) $profile['phone'])) {
    json_response(['ok' => false, 'message' => 'This phone number is already registered. Please log in.'], 409);
}

$photoPath = save_member_photo($profile['fan'], $profile['photo'] ?? '');

$stmt = db()->prepare('
    INSERT INTO members (member_code, fan, full_name, full_name_am, phone, address, dob, gender, photo_path, status, created_at, last_login_at, face_verified_at, face_match_score)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
');
$stmt->execute([
    next_member_code(),
    $profile['fan'],
    $profile['full_name'],
    $profile['full_name_am'],
    $profile['phone'],
    $profile['address'],
    $profile['dob'],
    $profile['gender'],
    $photoPath,
    'active',
    date('c'),
    date('c'),
    $_SESSION['face_check']['checked_at'] ?? date('c'),
    isset($_SESSION['face_check']['distance']) ? (string) $_SESSION['face_check']['distance'] : null,
]);

$memberId = (int) db()->lastInsertId();
db()->prepare('UPDATE members SET fayda_verified_at = ? WHERE id = ?')->execute([date('c'), $memberId]);
$_SESSION['member_id'] = $memberId;
unset($_SESSION['otp_flow'], $_SESSION['pending_profile'], $_SESSION['face_check']);
activity_log($memberId, 'register', 'Member registered with Fayda OTP and face verification');
audit_log('member_registered', 'member', $memberId, 'Fayda registration completed');
sms_notify_registration($memberId);

json_response(['ok' => true, 'message' => 'Account created.', 'redirect' => 'app/index.php']);
