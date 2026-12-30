<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$member = require_member();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $password = (string) ($_POST['new_password'] ?? '');
    $min = (int) setting('password_min_length', '8');
    if (strlen($password) < $min) {
        flash_set('error', t('Password must be at least {min} characters.', ['min' => $min]));
    } else {
        db()->prepare('UPDATE members SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), (int) $member['id']]);
        activity_log((int) $member['id'], 'password_set', 'Optional account password updated');
        flash_set('success', t('Password saved. Login still uses phone OTP.'));
    }
    redirect('security.php');
}

dash_start(t('Security Settings'), 'user', 'security.php');
?>
<div class="page-head"><div><h1><?= th('Security Settings') ?></h1><p class="muted"><?= th('This account signs in with phone number and OTP.') ?></p></div></div>
<section class="form-card">
    <h2><?= th('Change password') ?></h2>
    <p class="muted"><?= th('You may set an optional local password. Phone OTP remains the login method.') ?></p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <div class="field"><label><?= th('New password') ?></label><input type="password" name="new_password" required></div>
        <p><button class="btn" type="submit"><?= th('Save password') ?></button></p>
    </form>
</section>
<section class="panel">
    <h2><?= th('Active sessions') ?></h2>
    <p><?= th('This browser session is active.') ?></p>
    <p><a class="btn secondary" href="../logout.php"><?= th('Terminate this session') ?></a></p>
    <p class="muted"><?= th('Login is verified with a phone OTP. Extra app-based 2FA is not available yet.') ?></p>
</section>
<?php dash_end(); ?>
