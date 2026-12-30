<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once __DIR__ . '/includes/bootstrap.php';
session_logout_all();
?>
<!DOCTYPE html>
<html lang="<?= h(app_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <title><?= th('Logged out') ?> | Digital Equb</title>
    <?= favicon_tags() ?>
    <script src="session-sync.js"></script>
</head>
<body>
    <script>
        window.digitalequbMarkSession?.("guest");
        location.replace("index.php");
    </script>
    <p><a href="index.php"><?= th('Continue to Digital Equb') ?></a></p>
</body>
</html>
