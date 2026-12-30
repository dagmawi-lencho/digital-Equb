<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

$preview = isset($_GET['preview']) && !empty($_SESSION['admin_id']);
$config = $preview ? website_draft() : website_published();

if (!$preview && (!website_flag($config['general'], 'website_available') || website_flag($config['general'], 'maintenance_mode', '0'))) {
    json_response(['ok' => false, 'message' => 'The public website is temporarily unavailable.', 'maintenance' => true], 503);
}

$public = $config;
unset($public['general']['maintenance_mode']);

json_response([
    'ok' => true,
    'preview' => $preview,
    'config' => $public,
    'equbs' => website_public_equbs($config),
    'session' => website_session_payload(),
    'published_at' => setting('website_published_at', ''),
]);
