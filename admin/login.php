<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $error = 'Session expired. Try again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $stmt = db()->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_id'] = (int) $admin['id'];
            db()->prepare('UPDATE admins SET last_login_at = ? WHERE id = ?')->execute([date('c'), (int) $admin['id']]);
            record_login('admin', (int) $admin['id'], $username, true);
            audit_log('admin_login', 'admin', (int) $admin['id'], 'Super admin signed in');
            header('Location: index.php');
            exit;
        }

        record_login('admin', null, $username, false);
        $error = 'Invalid admin username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin login | Digital Equb</title>
    <link rel="icon" href="../picture/digital_equb_logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
</head>
<body class="auth-body">
    <main class="login-page admin-login-page">
        <section class="design">
            <a class="auth-logo" href="../index1.htm">
                <img src="../picture/digital_equb_logo.png" alt="Digital Equb">
            </a>
            <p class="auth-kicker">Admin portal</p>
            <h1>Keep every circle on track.</h1>
            <p class="auth-copy">Sign in to oversee members, Equbs, payments, and platform settings.</p>
            <ul class="auth-points">
                <li>Member and Equb management</li>
                <li>Payment and payout review</li>
                <li>Secure admin access</li>
            </ul>
        </section>

        <section class="form">
            <a class="back-home" href="../index1.htm">Back to home</a>
            <div class="welcome">
                <h2>Admin login</h2>
                <p>Use your administrator username and password.</p>
            </div>

            <?php if ($error): ?>
                <p class="form-banner is-error" role="alert"><?= h($error) ?></p>
            <?php endif; ?>

            <form method="post" novalidate>
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <div class="input-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= h($username) ?>" placeholder="Admin username" autocomplete="username" required>
                </div>
                <div class="input-group">
                    <label for="password">Password</label>
                    <div class="password-box">
                        <input type="password" id="password" name="password" placeholder="Admin password" autocomplete="current-password" required>
                        <button type="button" class="toggle-password" data-target="password" aria-label="Show password">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>
                </div>
                <button type="submit">Log in</button>
            </form>

            <p class="switch-page">
                Member account?
                <a href="../login.php">Log in with phone OTP</a>
            </p>
        </section>
    </main>
    <script>
        document.querySelector(".toggle-password")?.addEventListener("click", function () {
            const input = document.getElementById(this.getAttribute("data-target"));
            if (!input) return;
            const showing = input.type === "text";
            input.type = showing ? "password" : "text";
            this.setAttribute("aria-label", showing ? "Show password" : "Hide password");
        });
    </script>
</body>
</html>
