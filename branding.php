<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$file = str_replace('\\', '/', (string) ($_GET['f'] ?? ''));
if ($file === '' || str_contains($file, '..') || !preg_match('#^branding/[a-zA-Z0-9._-]+$#', $file)) {
    http_response_code(404);
    exit('Not found');
}

$full = __DIR__ . '/data/' . $file;
if (!is_file($full)) {
    http_response_code(404);
    exit('Not found');
}

$ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
$types = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    'ico' => 'image/x-icon',
    'svg' => 'image/svg+xml',
];
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300');
if ($ext === 'svg') {
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:");
}
readfile($full);
