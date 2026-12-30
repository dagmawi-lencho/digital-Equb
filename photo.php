<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$member = current_member();
$isAdmin = !empty($_SESSION['admin_id']);

if (!$isAdmin && (!$member || (int) $member['id'] !== $id)) {
    http_response_code(403);
    exit('Forbidden');
}

$stmt = db()->prepare('SELECT photo_path FROM members WHERE id = ?');
$stmt->execute([$id]);
$path = $stmt->fetchColumn();

if (!$path) {
    http_response_code(404);
    exit('Not found');
}

$full = __DIR__ . '/data/' . $path;
if (!is_file($full)) {
    http_response_code(404);
    exit('Not found');
}

header('Content-Type: image/jpeg');
readfile($full);
