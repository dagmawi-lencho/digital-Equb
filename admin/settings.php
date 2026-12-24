<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $base = trim((string) ($_POST['fayda_api_base'] ?? ''));
    $key = trim((string) ($_POST['fayda_api_key'] ?? ''));
    $demo = isset($_POST['demo_mode']) ? '1' : '0';
    $newPassword = (string) ($_POST['new_password'] ?? '');

    if ($base === '' || $key === '') {
        $error = 'API base URL and API key are required.';
    } else {
        set_setting('fayda_api_base', $base);
        set_setting('fayda_api_key', $key);
        set_setting('demo_mode', $demo);

        if ($newPassword !== '') {
            if (strlen($newPassword) < 6) {
                $error = 'Admin password must be at least 6 characters.';
            } else {
                $stmt = db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
                $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $_SESSION['admin_id']]);
            }
        }

        if ($error === '') {
            $message = 'Settings saved.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | Digital Equb Admin</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <?php include __DIR__ . '/nav.php'; ?>
    <main class="admin-main">
        <h1>Settings</h1>
        <p class="muted">The Fayda API key stays on the server and is never sent to the browser pages.</p>
        <?php if ($message): ?><p class="banner success"><?= h($message) ?></p><?php endif; ?>
        <?php if ($error): ?><p class="banner error"><?= h($error) ?></p><?php endif; ?>

        <form method="post" class="settings-form">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <label for="fayda_api_base">Fayda API base URL</label>
            <input type="url" id="fayda_api_base" name="fayda_api_base" value="<?= h(setting('fayda_api_base')) ?>" required>

            <label for="fayda_api_key">Fayda API key</label>
            <input type="text" id="fayda_api_key" name="fayda_api_key" value="<?= h(setting('fayda_api_key')) ?>" required>

            <label class="check">
                <input type="checkbox" name="demo_mode" <?= setting('demo_mode') === '1' ? 'checked' : '' ?>>
                Demo mode for local testing. OTP is 123456. FAN 1111111111111111 is treated as under 18.
            </label>

            <label for="new_password">New admin password</label>
            <input type="password" id="new_password" name="new_password" placeholder="Leave blank to keep current password">

            <button type="submit">Save settings</button>
        </form>
    </main>
</body>
</html>
