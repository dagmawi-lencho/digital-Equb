<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once __DIR__ . '/includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="<?= h(app_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= th('Privacy Policy') ?> | <?= h(system_name()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style1.css">
    <?= favicon_tags() ?>
    <meta name="theme-color" content="#0a4d3b">
    <link rel="stylesheet" href="legal.css">
</head>
<body class="lang-<?= h(app_lang()) ?>">
    <header class="site-header">
        <nav class="navbar">
            <a class="logo" href="index.php">
                <img src="picture/digital_equb_logo.png" alt="<?= h(system_name()) ?>">
            </a>
            <div class="auth-lang"><?= lang_switcher_html() ?></div>
            <a href="index.php" class="login-btn"><?= th('Back to Home') ?></a>
        </nav>
    </header>

    <main class="legal">
        <h1><?= th('Privacy Policy') ?></h1>
        <p class="updated"><?= th('Last updated: December 24, 2026') ?></p>

        <section>
            <h2><?= th('1. Information Collection') ?></h2>
            <p><?= th('Digital Equb collects a member\'s Fayda FAN, then retrieves verified details such as full name, phone number, address, date of birth, and profile photo after OTP verification. Registration also uses the device camera for a live face check against the Fayda photograph. The live camera frames are used for that check and are not kept as a video.') ?></p>
        </section>

        <section>
            <h2><?= th('2. Use of Information') ?></h2>
            <p><?= th('Users\' information is used to verify identity, manage accounts and group membership, record payments, process payouts, and send notifications.') ?></p>
        </section>

        <section>
            <h2><?= th('3. Information Sharing') ?></h2>
            <p><?= th('Information may be shared with authorized administrators, Fayda, Telebirr, and CBE when necessary for identity verification and payment services.') ?></p>
        </section>

        <section>
            <h2><?= th('4. Information Storage and Protection') ?></h2>
            <p><?= th('Digital Equb keeps users\' information while their accounts are active and protects it from unauthorized access. Necessary financial records may be kept after account closure.') ?></p>
        </section>
    </main>

    <footer class="footer">
        <div class="footer-bottom">
            <p>&copy; 2026 <?= h(system_name()) ?>. <?= th('All rights reserved.') ?></p>
            <p><a href="term.php"><?= th('Terms and Conditions') ?></a></p>
        </div>
    </footer>
</body>
</html>
