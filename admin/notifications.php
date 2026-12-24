<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? 'save');
    if ($action === 'reminders') {
        $result = sms_send_deadline_reminders();
        audit_log('sms_deadline_reminders', 'settings', null, 'Sent ' . $result['sent'] . ', skipped ' . $result['skipped']);
        flash_set($result['sent'] > 0 ? 'success' : 'error', 'Deadline reminders sent: ' . $result['sent'] . '. Skipped: ' . $result['skipped'] . '.');
        redirect('notifications.php');
    }

    foreach (['notify_email','notify_sms','notify_payment','notify_equb','notify_deadline','notify_payout'] as $key) {
        set_setting($key, isset($_POST[$key]) ? '1' : '0');
    }
    audit_log('notification_settings', 'settings', null, 'Notification preferences saved');
    flash_set('success', 'Notification settings saved.');
    redirect('notifications.php');
}

$smsReady = geezsms_token() !== '';
$logs = db()->query('SELECT * FROM sms_logs ORDER BY id DESC LIMIT 25')->fetchAll();

dash_start('Notifications', 'admin', 'notifications.php');
?>
<div class="page-head"><div><h1>Notification Settings</h1><p class="muted">SMS is sent through GeezSMS for registration, Equb joins, draws, payments, payouts, cancellations, and deadline reminders.</p></div></div>
<section class="panel">
    <h2>GeezSMS</h2>
    <p><?= $smsReady ? 'GeezSMS token is stored. SMS alerts can send when the switches below are on.' : 'Add the GeezSMS token in API Integrations before SMS can send.' ?></p>
    <p><a class="btn secondary" href="integrations.php">Open API Integrations</a></p>
</section>
<form method="post" class="form-card">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <label class="check"><input type="checkbox" name="notify_email" <?= setting('notify_email') === '1' ? 'checked' : '' ?>> Email notification settings</label>
    <label class="check"><input type="checkbox" name="notify_sms" <?= setting('notify_sms') === '1' ? 'checked' : '' ?>> SMS notification settings</label>
    <label class="check"><input type="checkbox" name="notify_payment" <?= setting('notify_payment') === '1' ? 'checked' : '' ?>> Payment notification settings</label>
    <label class="check"><input type="checkbox" name="notify_equb" <?= setting('notify_equb') === '1' ? 'checked' : '' ?>> Equb reminder settings</label>
    <label class="check"><input type="checkbox" name="notify_deadline" <?= setting('notify_deadline') === '1' ? 'checked' : '' ?>> Contribution deadline reminders</label>
    <label class="check"><input type="checkbox" name="notify_payout" <?= setting('notify_payout') === '1' ? 'checked' : '' ?>> Payout notifications</label>
    <p class="muted">Email is stored for later. SMS uses GeezSMS. Registration SMS follows the main SMS switch.</p>
    <p><button class="btn" type="submit">Save notification settings</button></p>
</form>
<form method="post" class="form-card">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="reminders">
    <h2>Contribution deadline reminders</h2>
    <p class="muted">Send SMS to members whose next contribution is due today or overdue.</p>
    <p><button class="btn secondary" type="submit">Send deadline reminders</button></p>
</form>
<section class="panel">
    <h2>Recent SMS</h2>
    <?php if (!$logs): ?><p class="empty">No SMS has been attempted yet.</p><?php endif; ?>
    <?php foreach ($logs as $log): ?>
        <div class="list-row">
            <div>
                <strong><?= h($log['event']) ?> · <?= h($log['status']) ?></strong>
                <span class="muted"><?= h($log['phone'] ?: 'No phone') ?> · <?= h($log['created_at']) ?></span>
                <span class="muted"><?= h($log['message']) ?></span>
            </div>
        </div>
    <?php endforeach; ?>
</section>
<?php dash_end(); ?>
