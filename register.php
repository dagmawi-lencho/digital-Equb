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
    <title>Create account | Digital Equb</title>
    <link rel="icon" href="picture/digital_equb_logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=20261225b">
    <script src="assets/face-api.min.js" defer></script>
    <script src="fayda-auth.js?v=20261225b" defer></script>
    <script src="face-verify.js?v=20261225b" defer></script>
</head>
<body class="auth-body">
    <main class="register-page">
        <section class="register-design">
            <a class="auth-logo" href="index1.htm">
                <img src="picture/digital_equb_logo.png" alt="Digital Equb">
            </a>
            <p class="auth-kicker">Join the circle</p>
            <h1>Save together, grow together.</h1>
            <p class="auth-copy">Register with your Fayda FAN. We will verify OTP, then match a live face to your Fayda photograph.</p>
            <ul class="auth-points">
                <li>16-digit Fayda FAN</li>
                <li>OTP verification</li>
                <li>Live face verification</li>
                <li>Age 18+ only</li>
            </ul>
        </section>

        <section class="register-section">
            <div class="register-card">
                <a class="back-home" href="index1.htm">Back to home</a>
                <div class="register-welcome">
                    <h2>Create your account</h2>
                    <p>Enter your FAN, confirm the OTP, complete the live face check, then review the details from Fayda.</p>
                </div>

                <p class="form-banner" id="formMessage" role="alert" hidden></p>

                <form id="fanForm" data-purpose="register" novalidate>
                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                    <div class="register-field">
                        <label for="fan">Fayda FAN</label>
                        <input type="text" id="fan" name="fan" placeholder="XXXX XXXX XXXX XXXX" inputmode="numeric" maxlength="19" autocomplete="off" required>
                        <span class="field-hint">Use the 16-digit Fayda Alias Number from your Fayda ID.</span>
                        <span class="field-error" id="fanError"></span>
                    </div>
                    <label class="terms">
                        <input type="checkbox" id="terms" name="terms" required>
                        <span>I agree to the <a href="term.html">Terms and Conditions</a> and <a href="privacy.html">Privacy Policy</a>.</span>
                    </label>
                    <span class="field-error" id="termsError"></span>
                    <button type="submit" class="register-button">Send OTP</button>
                </form>

                <form id="otpForm" hidden novalidate>
                    <div class="register-field">
                        <label for="otp">OTP code</label>
                        <input type="text" id="otp" name="otp" placeholder="6-digit code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required>
                        <span class="field-hint" id="otpHint">Enter the OTP sent to the phone linked with your Fayda ID.</span>
                        <span class="field-error" id="otpError"></span>
                    </div>
                    <button type="submit" class="register-button">Verify OTP</button>
                    <button type="button" class="text-button" id="backToFan">Use a different FAN</button>
                </form>

                <div id="faceCheck" hidden>
                    <ol class="face-steps">
                        <li data-step="position" class="is-active">1. Position</li>
                        <li data-step="blink">2. Liveness</li>
                        <li data-step="match">3. Verify</li>
                    </ol>
                    <div class="face-stage" id="faceStage">
                        <video id="faceVideo" playsinline webkit-playsinline autoplay muted></video>
                        <div class="face-oval" aria-hidden="true"></div>
                        <div class="face-guide">
                            <strong id="faceGuideTitle">Face verification</strong>
                            <p id="faceStatus">We will guide you through a live camera check.</p>
                        </div>
                        <canvas id="faceCanvas" hidden></canvas>
                    </div>
                    <p class="field-hint">Follow the prompts. Keep your face inside the oval, then close your eyes and hold.</p>
                    <button type="button" class="register-button" id="startFaceCheck" hidden>Start camera and verify face</button>
                    <button type="button" class="text-button" id="retryFaceCheck" hidden>Try face check again</button>
                </div>

                <div id="profileReview" hidden>
                    <div class="profile-preview">
                        <img id="profilePhoto" alt="Fayda profile photo" hidden>
                        <div>
                            <h3 id="profileName"></h3>
                            <p id="profileNameAm" class="muted"></p>
                        </div>
                    </div>
                    <dl class="profile-details">
                        <div><dt>FAN</dt><dd id="profileFan"></dd></div>
                        <div><dt>Phone</dt><dd id="profilePhone"></dd></div>
                        <div><dt>Address</dt><dd id="profileAddress"></dd></div>
                        <div><dt>Date of birth</dt><dd id="profileDob"></dd></div>
                        <div><dt>Age</dt><dd id="profileAge"></dd></div>
                        <div><dt>Gender</dt><dd id="profileGender"></dd></div>
                    </dl>
                    <button type="button" class="register-button" id="confirmRegister">Confirm and create account</button>
                </div>

                <p class="register-switch">
                    Already have an account?
                    <a href="login.php">Log in</a>
                </p>
            </div>
        </section>
    </main>
</body>
</html>
