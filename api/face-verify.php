<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
set_time_limit(90);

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

$result = face_verify_registration(
    $profile,
    (string) ($input['live_frame'] ?? ''),
    (string) ($input['blink_frame'] ?? ''),
    !empty($input['liveness_passed'])
);

if (empty($result['ok'])) {
    unset($_SESSION['face_check']);
    json_response(['ok' => false, 'message' => $result['message']], 422);
}

json_response([
    'ok' => true,
    'message' => $result['message'],
]);
