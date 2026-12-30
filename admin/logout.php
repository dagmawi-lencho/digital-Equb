<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
if (!empty($_SESSION['admin_id'])) {
    audit_log('admin_logout', 'admin', (int) $_SESSION['admin_id'], 'Super admin signed out');
}
session_logout_all();
?>
<!DOCTYPE html>
<html lang="<?= h(app_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <title><?= th('Logged out') ?> | Digital Equb</title>
    <?= favicon_tags('../') ?>
    <script src="../session-sync.js"></script>
</head>
<body>
    <script>
        window.digitalequbMarkSession?.("guest");
        location.replace("login.php");
    </script>
    <p><a href="login.php"><?= th('Continue to admin login') ?></a></p>
</body>
</html>
