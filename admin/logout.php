<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
if (!empty($_SESSION['admin_id'])) {
    audit_log('admin_logout', 'admin', (int) $_SESSION['admin_id'], 'Super admin signed out');
}
unset($_SESSION['admin_id']);
header('Location: login.php');
exit;
