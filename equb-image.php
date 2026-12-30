<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$id = resolve_equb_id($_GET['id'] ?? '');
$stmt = db()->prepare('SELECT image_path, is_public, status FROM equbs WHERE id = ?');
$stmt->execute([$id]);
$equb = $stmt->fetch();
$isAdmin = !empty($_SESSION['admin_id']);

if (!$equb || empty($equb['image_path'])) {
    http_response_code(404);
    exit('Not found');
}
if (!$isAdmin && ((int) $equb['is_public'] !== 1 || !in_array($equb['status'], ['upcoming', 'active'], true))) {
    http_response_code(404);
    exit('Not found');
}

$full = __DIR__ . '/data/' . ltrim((string) $equb['image_path'], '/');
if (!is_file($full)) {
    http_response_code(404);
    exit('Not found');
}

$ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
$types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Cache-Control: public, max-age=120');
readfile($full);
