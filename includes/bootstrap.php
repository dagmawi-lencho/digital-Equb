<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

date_default_timezone_set('Africa/Addis_Ababa');

$secureCookie = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443')
    || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
$hostHeader = (string) ($_SERVER['HTTP_HOST'] ?? '');
$hostName = strtolower((string) preg_replace('/:\d+$/', '', $hostHeader));
$localHost = in_array($hostName, ['localhost', '127.0.0.1', '::1'], true);
$requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (PHP_SAPI !== 'cli' && !$secureCookie && !$localHost && $hostHeader !== '' && in_array($requestMethod, ['GET', 'HEAD'], true)) {
    header('Location: https://' . $hostHeader . (string) ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

$sessionDir = dirname(__DIR__) . '/data/sessions';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0775, true);
}
if (is_dir($sessionDir) && is_writable($sessionDir)) {
    session_save_path($sessionDir);
}

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secureCookie,
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/platform.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/fayda.php';
require_once __DIR__ . '/verifyet.php';
require_once __DIR__ . '/geezsms.php';
require_once __DIR__ . '/face.php';
require_once __DIR__ . '/website.php';

db_init();
website_ensure_defaults();
session_enforce_single_account();

$timeout = (int) setting('session_timeout_minutes', '120');
if (!empty($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > ($timeout * 60)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();
app_lang();
handle_member_contribution_post();
