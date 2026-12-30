<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once __DIR__ . '/includes/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="<?= h(app_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= th('Terms and Conditions') ?> | <?= h(system_name()) ?></title>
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
        <h1><?= th('Terms and Conditions') ?></h1>
        <p class="updated"><?= th('Last updated: December 24, 2026') ?></p>

        <section>
            <h2><?= th('1. Acceptance of Terms') ?></h2>
            <p><?= th('By registering or using Digital Equb, users agree to these Terms and Conditions and the Privacy Policy.') ?></p>
        </section>

        <section>
            <h2><?= th('2. Account Registration') ?></h2>
            <ul>
                <li><?= th('Users must be at least 18 years old.') ?></li>
                <li><?= th('Users must register with a 16-digit Fayda FAN and verify with OTP.') ?></li>
                <li><?= th('Registration also requires a live camera face check that matches the Fayda photograph.') ?></li>
                <li><?= th('After registration, users log in with their phone number and an SMS OTP.') ?></li>
                <li><?= th('Account details such as name, phone, address, and photo are taken from Fayda.') ?></li>
                <li><?= th('Users are responsible for keeping their phone OTP and account access secure.') ?></li>
            </ul>
        </section>

        <section>
            <h2><?= th('3. Joining Equb Groups') ?></h2>
            <ul>
                <li><?= th('Users can browse groups created by the administrator.') ?></li>
                <li><?= th('Users cannot create their own groups.') ?></li>
                <li><?= th('Users must receive administrator approval before joining a group.') ?></li>
                <li><?= th('Members must read and accept the Group Agreement before joining.') ?></li>
                <li><?= th('Groups that do not reach the required number of members before the joining deadline will be removed.') ?></li>
            </ul>
        </section>

        <section>
            <h2><?= th('4. Contributions and Payments') ?></h2>
            <ul>
                <li><?= th('Members must pay their contributions according to the group\'s payment schedule.') ?></li>
                <li><?= th('Payments are made through supported methods: Telebirr and CBE.') ?></li>
                <li><?= th('Members receive a one-day grace period after the payment deadline to pay their contribution plus a late payment fee of 100 ETB.') ?></li>
                <li><?= th('If a member makes late payments more than three times, the organization will take the member\'s saved money.') ?></li>
            </ul>
        </section>

        <section>
            <h2><?= th('5. Winner Selection') ?></h2>
            <ul>
                <li><?= th('Winners are selected through the platform\'s digital selection process.') ?></li>
                <li><?= th('All group members remain eligible for winner selection, including members with unpaid contributions.') ?></li>
                <li><?= th('Each member can win only once during the same Equb cycle.') ?></li>
            </ul>
        </section>

        <section>
            <h2><?= th('6. Payouts and Service Fees') ?></h2>
            <ul>
                <li><?= th('The administrator is responsible for processing winner payouts.') ?></li>
                <li><?= th('A 2% service fee is deducted from the winner\'s payout.') ?></li>
                <li><?= th('Digital Equb may use its reserve fund to cover missing contributions so that the winner\'s payout is not delayed.') ?></li>
                <li><?= th('Members remain responsible for their unpaid contributions.') ?></li>
            </ul>
        </section>

        <section>
            <h2><?= th('7. User Responsibilities') ?></h2>
            <ul>
                <li><?= th('Users must provide truthful information.') ?></li>
                <li><?= th('Members must follow the platform rules and Group Agreement.') ?></li>
                <li><?= th('Users must not misuse the platform or provide false payment information.') ?></li>
            </ul>
        </section>

        <section>
            <h2><?= th('8. Account Suspension') ?></h2>
            <p><?= th('The administrator may issue a warning, suspend, or terminate an account depending on the seriousness of the user\'s violation.') ?></p>
        </section>
    </main>

    <footer class="footer">
        <div class="footer-bottom">
            <p>&copy; 2026 <?= h(system_name()) ?>. <?= th('All rights reserved.') ?></p>
            <p><a href="privacy.php"><?= th('Privacy Policy') ?></a></p>
        </div>
    </footer>
</body>
</html>
