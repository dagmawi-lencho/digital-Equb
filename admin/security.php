<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'password') {
        $password = (string) ($_POST['new_password'] ?? '');
        $min = (int) setting('password_min_length', '8');
        if (strlen($password) < $min) {
            flash_set('error', t('Password must be at least {min} characters.', ['min' => $min]));
        } else {
            db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), (int) $_SESSION['admin_id']]);
            audit_log('admin_password_changed', 'admin', (int) $_SESSION['admin_id'], 'Password updated');
            flash_set('success', t('Admin password updated.'));
        }
    } elseif ($action === 'policy') {
        set_setting('password_min_length', (string) max(6, (int) ($_POST['password_min_length'] ?? 8)));
        set_setting('session_timeout_minutes', (string) max(15, (int) ($_POST['session_timeout_minutes'] ?? 120)));
        audit_log('security_policy_updated', 'settings', null, 'Password and session policy saved');
        flash_set('success', t('Security policy saved.'));
    }
    redirect('security.php');
}

$logins = db()->query('SELECT * FROM login_history ORDER BY id DESC LIMIT 25')->fetchAll();
$failed = db()->query('SELECT * FROM login_history WHERE success = 0 ORDER BY id DESC LIMIT 15')->fetchAll();
$audits = db()->query('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 25')->fetchAll();

dash_start(t('Security'), 'admin', 'security.php');
?>
<div class="page-head"><div><h1><?= th('Security Settings') ?></h1><p class="muted"><?= th('Password policy, login history, and administrative activity.') ?></p></div></div>
<section class="form-card">
    <h2><?= th('Password policy and session management') ?></h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="policy">
        <div class="form-grid">
            <div class="field"><label><?= th('Minimum password length') ?></label><input type="number" name="password_min_length" value="<?= h(setting('password_min_length', '8')) ?>"></div>
            <div class="field"><label><?= th('Session timeout (minutes)') ?></label><input type="number" name="session_timeout_minutes" value="<?= h(setting('session_timeout_minutes', '120')) ?>"></div>
        </div>
        <p><button class="btn" type="submit"><?= th('Save policy') ?></button></p>
    </form>
</section>
<section class="form-card">
    <h2><?= th('Change admin password') ?></h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="password">
        <div class="field"><label><?= th('New password') ?></label><input type="password" name="new_password" required></div>
        <p><button class="btn" type="submit"><?= th('Update password') ?></button></p>
    </form>
    <p class="muted"><?= th('Members log in with phone OTP. Extra app-based 2FA is not available yet.') ?></p>
</section>
<section class="panel">
    <h2><?= th('Active session') ?></h2>
    <p><?= h(t('This browser session is active for admin ID {id}.', ['id' => (int) $_SESSION['admin_id']])) ?></p>
    <p><a class="btn secondary" href="logout.php"><?= th('Terminate this session') ?></a></p>
</section>
<section class="panel">
    <h2><?= th('Login history') ?></h2>
    <div class="table-wrap"><table><thead><tr><th><?= th('Actor') ?></th><th><?= th('Identifier') ?></th><th><?= th('Result') ?></th><th><?= th('IP') ?></th><th><?= th('Date') ?></th></tr></thead><tbody>
    <?php if (!$logins): ?><tr><td colspan="5" class="empty"><?= th('No login history yet.') ?></td></tr><?php endif; ?>
    <?php foreach ($logins as $row): ?><tr><td><?= h(t_status($row['actor_type'])) ?></td><td><?= h($row['identifier']) ?></td><td><?= $row['success'] ? th('Success') : th('Failed') ?></td><td><?= h($row['ip_address']) ?></td><td><?= h($row['created_at']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<section class="panel">
    <h2><?= th('Failed login monitoring') ?></h2>
    <?php if (!$failed): ?><p class="empty"><?= th('No failed logins recorded.') ?></p><?php endif; ?>
    <?php foreach ($failed as $row): ?><p><?= h(t_status($row['actor_type'])) ?> · <?= h($row['identifier']) ?> · <?= h($row['created_at']) ?></p><?php endforeach; ?>
</section>
<section class="panel">
    <h2><?= th('Administrative activity logs') ?></h2>
    <ul class="timeline">
        <?php if (!$audits): ?><li class="empty"><?= th('No audit records yet.') ?></li><?php endif; ?>
        <?php foreach ($audits as $row): ?><li><strong><?= h(t_action($row['action'])) ?></strong> · <?= h(t((string) $row['details'])) ?><br><span class="muted"><?= h($row['created_at']) ?></span></li><?php endforeach; ?>
    </ul>
</section>
<?php dash_end(); ?>
