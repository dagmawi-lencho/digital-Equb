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

$profile = $_SESSION['pending_profile'] ?? null;
if (!$profile || empty($profile['fan'])) {
    json_response(['ok' => false, 'message' => 'Verify your Fayda OTP first.'], 400);
}

if (find_member_by_fan($profile['fan'])) {
    json_response(['ok' => false, 'message' => 'This Fayda FAN is already registered. Please log in.'], 409);
}

$minAge = (int) setting('min_age', '18');
if (($profile['age'] ?? 0) < $minAge) {
    json_response(['ok' => false, 'message' => 'You must be 18 or older to register.'], 403);
}

$photoPath = save_member_photo($profile['fan'], $profile['photo'] ?? '');

$stmt = db()->prepare('
    INSERT INTO members (fan, full_name, full_name_am, phone, address, dob, gender, photo_path, status, created_at, last_login_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
');
$stmt->execute([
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
]);

$_SESSION['member_id'] = (int) db()->lastInsertId();
unset($_SESSION['otp_flow'], $_SESSION['pending_profile']);

json_response(['ok' => true, 'message' => 'Account created.', 'redirect' => 'member.php']);
