<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Cache-Control: no-store');
json_response(['ok' => true, 'session' => website_session_payload()]);
