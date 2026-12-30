<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once __DIR__ . '/includes/bootstrap.php';
if (current_member()) {
    header('Location: app/index.php');
    exit;
}
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="<?= h(app_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= th('Log in') ?> | <?= h(system_name()) ?></title>
    <?= favicon_tags() ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=20261225m">
    <?= auth_i18n_script() ?>
    <script src="session-sync.js" defer></script>
    <script src="fayda-auth.js?v=20261228f" defer></script>
</head>
<body class="auth-body lang-<?= h(app_lang()) ?>">
    <main class="login-page">
        <section class="design">
            <a class="auth-logo" href="index.php">
                <img src="picture/digital_equb_logo.png" alt="<?= h(system_name()) ?>">
            </a>
            <p class="auth-kicker"><?= th('Welcome back') ?></p>
            <h1><?= th('Save together, grow together.') ?></h1>
            <p class="auth-copy"><?= th('Log in with your phone number and the OTP sent by SMS.') ?></p>
            <ul class="auth-points">
                <li><?= th('No password to remember') ?></li>
                <li><?= th('Phone OTP verification') ?></li>
                <li><?= th('Secure member access') ?></li>
            </ul>
        </section>

        <section class="form">
            <div class="auth-lang"><?= lang_switcher_html() ?></div>
            <a class="back-home" href="index.php"><?= th('Back to home') ?></a>
            <div class="welcome">
                <h2><?= th('Log in to Digital Equb') ?></h2>
                <p><?= th('Use the phone number from your Fayda registration.') ?></p>
            </div>

            <p class="form-banner" id="formMessage" role="alert" hidden></p>

            <form id="phoneForm" data-purpose="login" novalidate>
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <div class="input-group">
                    <label for="phone"><?= th('Phone number') ?></label>
                    <input type="tel" id="phone" name="phone" placeholder="09XXXXXXXX" inputmode="tel" maxlength="16" autocomplete="tel" required>
                    <span class="field-error" id="phoneError"></span>
                </div>
                <button type="submit"><?= th('Send OTP') ?></button>
            </form>

            <form id="otpForm" hidden novalidate>
                <div class="input-group">
                    <label for="otp"><?= th('OTP code') ?></label>
                    <input type="text" id="otp" name="otp" placeholder="<?= th('6-digit code') ?>" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
                    <span class="field-hint"><?= th('Enter the 6-digit code from the SMS.') ?></span>
                    <span class="field-error" id="otpError"></span>
                </div>
                <button type="submit"><?= th('Verify and log in') ?></button>
                <button type="button" class="text-button" id="resendOtp" disabled><?= h(t('Resend OTP in {seconds}s', ['seconds' => 30])) ?></button>
                <button type="button" class="text-button" id="backToPhone"><?= th('Use a different phone number') ?></button>
            </form>

            <p class="switch-page">
                <?= th("Don't have an account?") ?>
                <a href="register.php"><?= th('Create account') ?></a>
            </p>
        </section>
    </main>
</body>
</html>
