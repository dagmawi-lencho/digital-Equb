<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (!empty($_SESSION['admin_id']) && empty($_SESSION['member_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $error = t('Session expired. Try again.');
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $stmt = db()->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_login_admin((int) $admin['id']);
            db()->prepare('UPDATE admins SET last_login_at = ? WHERE id = ?')->execute([date('c'), (int) $admin['id']]);
            record_login('admin', (int) $admin['id'], $username, true);
            audit_log('admin_login', 'admin', (int) $admin['id'], 'Super admin signed in');
            header('Location: index.php');
            exit;
        }

        record_login('admin', null, $username, false);
        $error = t('Invalid admin username or password.');
    }
}
?>
<!DOCTYPE html>
<html lang="<?= h(app_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= th('Admin login') ?> | <?= h(system_name()) ?></title>
    <?= favicon_tags('../') ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css?v=20261225m">
</head>
<body class="auth-body lang-<?= h(app_lang()) ?>">
    <main class="login-page admin-login-page">
        <section class="design">
            <a class="auth-logo" href="../index.php">
                <img src="../picture/digital_equb_logo.png" alt="<?= h(system_name()) ?>">
            </a>
            <p class="auth-kicker"><?= th('Admin portal') ?></p>
            <h1><?= th('Keep every circle on track.') ?></h1>
            <p class="auth-copy"><?= th('Sign in to oversee members, Equbs, payments, and platform settings.') ?></p>
            <ul class="auth-points">
                <li><?= th('Member and Equb management') ?></li>
                <li><?= th('Payment and payout review') ?></li>
                <li><?= th('Secure admin access') ?></li>
            </ul>
        </section>

        <section class="form">
            <div class="auth-lang"><?= lang_switcher_html() ?></div>
            <a class="back-home" href="../index.php"><?= th('Back to home') ?></a>
            <div class="welcome">
                <h2><?= th('Admin login') ?></h2>
                <p><?= th('Use your administrator username and password.') ?></p>
            </div>

            <?php if ($error): ?>
                <p class="form-banner is-error" role="alert"><?= h($error) ?></p>
            <?php endif; ?>

            <form method="post" novalidate>
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <div class="input-group">
                    <label for="username"><?= th('Username') ?></label>
                    <input type="text" id="username" name="username" value="<?= h($username) ?>" placeholder="<?= th('Admin username') ?>" autocomplete="username" required>
                </div>
                <div class="input-group">
                    <label for="password"><?= th('Password') ?></label>
                    <div class="password-box">
                        <input type="password" id="password" name="password" placeholder="<?= th('Admin password') ?>" autocomplete="current-password" required>
                        <button type="button" class="toggle-password" data-target="password" aria-label="<?= th('Show password') ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>
                <button type="submit"><?= th('Log in') ?></button>
            </form>

            <p class="switch-page">
                <?= th('Member account?') ?>
                <a href="../login.php"><?= th('Log in with phone OTP') ?></a>
            </p>
        </section>
    </main>
    <script src="../session-sync.js"></script>
    <script>
        if (<?= !empty($_SESSION['admin_id']) ? 'true' : 'false' ?>) window.digitalequbMarkSession?.("admin");
        document.querySelector(".toggle-password")?.addEventListener("click", function () {
            const input = document.getElementById(this.getAttribute("data-target"));
            if (!input) return;
            const showing = input.type === "text";
            input.type = showing ? "password" : "text";
            this.setAttribute("aria-label", showing ? <?= json_encode(t('Show password')) ?> : <?= json_encode(t('Hide password')) ?>);
        });
    </script>
</body>
</html>
