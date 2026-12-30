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
    <title><?= th('Create account') ?> | <?= h(system_name()) ?></title>
    <?= favicon_tags() ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=20261228e">
    <?= auth_i18n_script() ?>
    <script>
        if (location.protocol === "http:" && !/^(localhost|127\.0\.0\.1)$/i.test(location.hostname)) {
            location.replace("https://" + location.host + location.pathname + location.search + location.hash);
        }
    </script>
    <script src="assets/face-api.min.js" defer></script>
    <script src="session-sync.js" defer></script>
    <script src="fayda-auth.js?v=20261228f" defer></script>
    <script src="face-verify.js?v=20261228f" defer></script>
</head>
<body class="auth-body lang-<?= h(app_lang()) ?>">
    <main class="register-page">
        <section class="register-design">
            <a class="auth-logo" href="index.php">
                <img src="picture/digital_equb_logo.png" alt="<?= h(system_name()) ?>">
            </a>
            <p class="auth-kicker"><?= th('Join the circle') ?></p>
            <h1><?= th('Save together, grow together.') ?></h1>
            <p class="auth-copy"><?= th('Register with your Fayda FAN. We will verify OTP, then match a live face to your Fayda photograph.') ?></p>
            <ul class="auth-points">
                <li><?= th('16-digit Fayda FAN') ?></li>
                <li><?= th('OTP verification') ?></li>
                <li><?= th('Live face verification') ?></li>
                <li><?= th('Age 18+ only') ?></li>
            </ul>
        </section>

        <section class="register-section">
            <div class="register-card">
                <div class="auth-lang"><?= lang_switcher_html() ?></div>
                <a class="back-home" href="index.php"><?= th('Back to home') ?></a>
                <div class="register-welcome">
                    <h2><?= th('Create your account') ?></h2>
                    <p><?= th('Enter your FAN, confirm the OTP, complete the live face check, then review the details from Fayda.') ?></p>
                </div>

                <p class="form-banner" id="formMessage" role="alert" hidden></p>

                <form id="fanForm" data-purpose="register" novalidate>
                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                    <div class="register-field">
                        <label for="fan"><?= th('Fayda FAN') ?></label>
                        <input type="text" id="fan" name="fan" placeholder="XXXX XXXX XXXX XXXX" inputmode="numeric" maxlength="19" autocomplete="off" required>
                        <span class="field-hint"><?= th('Use the 16-digit Fayda Alias Number from your Fayda ID.') ?></span>
                        <span class="field-error" id="fanError"></span>
                    </div>
                    <label class="terms">
                        <input type="checkbox" id="terms" name="terms" required>
                        <span><?= th('I agree to the') ?> <a href="term.php"><?= th('Terms and Conditions') ?></a> <?= th('and') ?> <a href="privacy.php"><?= th('Privacy Policy') ?></a>.</span>
                    </label>
                    <span class="field-error" id="termsError"></span>
                    <button type="submit" class="register-button"><?= th('Send OTP') ?></button>
                </form>

                <form id="otpForm" hidden novalidate>
                    <div class="register-field">
                        <label for="otp"><?= th('OTP code') ?></label>
                        <input type="text" id="otp" name="otp" placeholder="<?= th('6-digit code') ?>" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
                        <span class="field-hint" id="otpHint"><?= th('Enter the OTP sent to the phone linked with your Fayda ID.') ?></span>
                        <span class="field-error" id="otpError"></span>
                    </div>
                    <button type="submit" class="register-button"><?= th('Verify OTP') ?></button>
                    <button type="button" class="text-button" id="backToFan"><?= th('Use a different FAN') ?></button>
                </form>

                <div id="faceCheck" hidden>
                    <ol class="face-steps">
                        <li data-step="position" class="is-active">1. <?= th('Position') ?></li>
                        <li data-step="blink">2. <?= th('Liveness') ?></li>
                        <li data-step="match">3. <?= th('Verify') ?></li>
                    </ol>
                    <div class="face-stage" id="faceStage">
                        <video id="faceVideo" playsinline webkit-playsinline autoplay muted></video>
                        <img id="facePreview" alt="" hidden>
                        <input type="file" id="faceCaptureInput" accept="image/*" capture="user" hidden>
                        <div class="face-oval" aria-hidden="true"></div>
                        <div class="face-guide">
                            <strong id="faceGuideTitle"><?= th('Face verification') ?></strong>
                            <p id="faceStatus"><?= th('We will guide you through a live camera check.') ?></p>
                        </div>
                        <canvas id="faceCanvas" hidden></canvas>
                    </div>
                    <p class="field-hint"><?= th('Follow the prompts. Keep your face inside the oval, then close your eyes and hold.') ?></p>
                    <button type="button" class="register-button" id="startFaceCheck" hidden><?= th('Start camera and verify face') ?></button>
                    <button type="button" class="text-button" id="retryFaceCheck" hidden><?= th('Try face check again') ?></button>
                </div>

                <div id="profileReview" hidden>
                    <div class="profile-preview">
                        <img id="profilePhoto" alt="<?= th('Fayda profile photo') ?>" hidden>
                        <div>
                            <h3 id="profileName"></h3>
                            <p id="profileNameAm" class="muted"></p>
                        </div>
                    </div>
                    <dl class="profile-details">
                        <div><dt>FAN</dt><dd id="profileFan"></dd></div>
                        <div><dt><?= th('Phone') ?></dt><dd id="profilePhone"></dd></div>
                        <div><dt><?= th('Address') ?></dt><dd id="profileAddress"></dd></div>
                        <div><dt><?= th('Date of birth') ?></dt><dd id="profileDob"></dd></div>
                        <div><dt><?= th('Age') ?></dt><dd id="profileAge"></dd></div>
                        <div><dt><?= th('Gender') ?></dt><dd id="profileGender"></dd></div>
                    </dl>
                    <button type="button" class="register-button" id="confirmRegister"><?= th('Confirm and create account') ?></button>
                </div>

                <p class="register-switch">
                    <?= th('Already have an account?') ?>
                    <a href="login.php"><?= th('Log in') ?></a>
                </p>
            </div>
        </section>
    </main>
</body>
</html>
