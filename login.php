<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_member()) {
    header('Location: member.php');
    exit;
}
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in | Digital Equb</title>
    <link rel="icon" href="picture/digital_equb_logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="fayda-auth.js" defer></script>
</head>
<body class="auth-body">
    <main class="login-page">
        <section class="design">
            <a class="auth-logo" href="index1.htm">
                <img src="picture/digital_equb_logo.png" alt="Digital Equb">
            </a>
            <p class="auth-kicker">Welcome back</p>
            <h1>Save together, grow together.</h1>
            <p class="auth-copy">Log in with your Fayda FAN and the OTP sent to your phone.</p>
            <ul class="auth-points">
                <li>No password to remember</li>
                <li>Fayda OTP verification</li>
                <li>Secure member access</li>
            </ul>
        </section>

        <section class="form">
            <a class="back-home" href="index1.htm">Back to home</a>
            <div class="welcome">
                <h2>Log in to Digital Equb</h2>
                <p>Use the same Fayda FAN you registered with.</p>
            </div>

            <p class="form-banner" id="formMessage" role="alert" hidden></p>

            <form id="fanForm" data-purpose="login" novalidate>
                <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                <div class="input-group">
                    <label for="fan">Fayda FAN</label>
                    <input type="text" id="fan" name="fan" placeholder="XXXX XXXX XXXX XXXX" inputmode="numeric" maxlength="19" required>
                    <span class="field-error" id="fanError"></span>
                </div>
                <button type="submit">Send OTP</button>
            </form>

            <form id="otpForm" hidden novalidate>
                <div class="input-group">
                    <label for="otp">OTP code</label>
                    <input type="text" id="otp" name="otp" placeholder="6-digit code" inputmode="numeric" maxlength="6" required>
                    <span class="field-error" id="otpError"></span>
                </div>
                <button type="submit">Verify and log in</button>
                <button type="button" class="text-button" id="backToFan">Use a different FAN</button>
            </form>

            <p class="switch-page">
                Don't have an account?
                <a href="register.php">Create account</a>
            </p>
        </section>
    </main>
</body>
</html>
