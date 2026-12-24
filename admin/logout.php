<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
unset($_SESSION['admin_id']);
header('Location: login.php');
exit;
