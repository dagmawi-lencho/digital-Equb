<?php
declare(strict_types=1);

date_default_timezone_set('Africa/Addis_Ababa');

$sessionDir = dirname(__DIR__) . '/data/sessions';
if (!is_dir($sessionDir)) {
    mkdir($sessionDir, 0775, true);
}
if (is_dir($sessionDir) && is_writable($sessionDir)) {
    session_save_path($sessionDir);
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/platform.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/fayda.php';
require_once __DIR__ . '/verifyet.php';
require_once __DIR__ . '/geezsms.php';
require_once __DIR__ . '/face.php';

db_init();

$timeout = (int) setting('session_timeout_minutes', '120');
if (!empty($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > ($timeout * 60)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();
