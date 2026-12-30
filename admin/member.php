<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$id = resolve_member_id($_GET['id'] ?? '');
$stmt = db()->prepare('SELECT * FROM members WHERE id = ?');
$stmt->execute([$id]);
$member = $stmt->fetch();
if (!$member) {
    flash_set('error', t('Member not found.'));
    redirect('members.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'status') {
        $status = ($_POST['status'] ?? '') === 'active' ? 'active' : 'inactive';
        db()->prepare('UPDATE members SET status = ? WHERE id = ?')->execute([$status, $id]);
        audit_log('member_status', 'member', $id, 'Status set to ' . $status);
        flash_set('success', t('Member status updated.'));
    } elseif ($action === 'vip') {
        $vip = !empty($member['is_vip']) ? 0 : 1;
        db()->prepare('UPDATE members SET is_vip = ?, vip_since = ? WHERE id = ?')->execute([$vip, $vip ? date('c') : null, $id]);
        audit_log('member_vip', 'member', $id, $vip ? 'VIP assigned' : 'VIP removed');
        flash_set('success', $vip ? t('VIP status assigned. This does not grant admin access.') : t('VIP status removed.'));
    } elseif ($action === 'delete') {
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($reason === '') {
            flash_set('error', t('A deletion reason is required.'));
        } else {
            db()->prepare('UPDATE members SET deleted_at = ?, deleted_by = ?, delete_reason = ?, status = ? WHERE id = ?')
                ->execute([date('c'), 'admin:' . (int) $_SESSION['admin_id'], $reason, 'inactive', $id]);
            audit_log('member_deleted', 'member', $id, $reason);
            flash_set('success', t('Member soft-deleted. Financial records were retained.'));
            redirect('members.php?view=deleted');
        }
    } elseif ($action === 'restore') {
        db()->prepare('UPDATE members SET deleted_at = NULL, deleted_by = NULL, delete_reason = NULL, status = ? WHERE id = ?')->execute(['active', $id]);
        audit_log('member_restored', 'member', $id, 'Member restored');
        flash_set('success', t('Member restored.'));
    } elseif ($action === 'purge') {
        $txnCount = (int) query_value('SELECT COUNT(*) FROM transactions WHERE member_id = ?', [$id]);
        if ($txnCount > 0) {
            flash_set('error', t('This member has financial records and cannot be permanently deleted.'));
        } else {
            db()->prepare('DELETE FROM equb_members WHERE member_id = ?')->execute([$id]);
            db()->prepare('DELETE FROM activity_logs WHERE member_id = ?')->execute([$id]);
            db()->prepare('DELETE FROM members WHERE id = ?')->execute([$id]);
            audit_log('member_purged', 'member', $id, 'Member permanently deleted');
            flash_set('success', t('Member permanently deleted.'));
            redirect('members.php?view=deleted');
        }
    }
    redirect('member.php?id=' . rawurlencode(member_public_id($member)));
}

$equbs = db()->prepare('SELECT e.*, em.joined_at, em.status AS membership_status FROM equb_members em JOIN equbs e ON e.id = em.equb_id WHERE em.member_id = ? ORDER BY em.id DESC');
$equbs->execute([$id]);
$equbs = $equbs->fetchAll();
$txns = db()->prepare('SELECT t.*, e.name AS equb_name FROM transactions t LEFT JOIN equbs e ON e.id = t.equb_id WHERE t.member_id = ? ORDER BY t.id DESC');
$txns->execute([$id]);
$txns = $txns->fetchAll();
$activity = db()->prepare('SELECT * FROM activity_logs WHERE member_id = ? ORDER BY id DESC LIMIT 20');
$activity->execute([$id]);
$activity = $activity->fetchAll();
$photo = member_photo_url($member);

dash_start($member['full_name'], 'admin', 'member.php');
?>
<div class="page-head">
    <div>
        <h1><?= h($member['full_name']) ?></h1>
        <p class="muted"><?= th('Member ID') ?> <?= h(member_public_id($member)) ?> · FAN <?= h(mask_fan($member['fan'])) ?></p>
    </div>
    <div class="quick-actions">
        <?php if (empty($member['deleted_at'])): ?>
            <a class="btn secondary" href="member-edit.php?id=<?= h(member_public_id($member)) ?>"><?= th('Edit Member') ?></a>
            <a class="btn secondary" href="transactions.php?member_id=<?= $id ?>"><?= th('View Transactions') ?></a>
        <?php endif; ?>
    </div>
</div>
<section class="detail-card profile-hero">
    <?php if ($photo): ?><img src="<?= h($photo) ?>" alt="<?= th('Profile photo') ?>"><?php else: ?><div class="avatar"></div><?php endif; ?>
    <dl class="dl-grid">
        <div><dt><?= th('Full Name') ?></dt><dd><?= h($member['full_name']) ?></dd></div>
        <div><dt><?= th('Amharic Name') ?></dt><dd><?= h($member['full_name_am'] ?: '—') ?></dd></div>
        <div><dt><?= th('Phone') ?></dt><dd><?= h($member['phone'] ?: '—') ?></dd></div>
        <div><dt><?= th('Email') ?></dt><dd><?= h($member['email'] ?: '—') ?></dd></div>
        <div><dt><?= th('Address') ?></dt><dd><?= h($member['address'] ?: '—') ?></dd></div>
        <div><dt><?= th('Date of birth') ?></dt><dd><?= h($member['dob'] ?: '—') ?></dd></div>
        <div><dt><?= th('Account Status') ?></dt><dd><span class="badge <?= h($member['deleted_at'] ? 'deleted' : $member['status']) ?>"><?= h(t_status($member['deleted_at'] ? 'deleted' : $member['status'])) ?></span></dd></div>
        <div><dt><?= th('VIP Status') ?></dt><dd><?= !empty($member['is_vip']) ? th('VIP since') . ' ' . h($member['vip_since']) : th('Regular member') ?></dd></div>
        <div><dt><?= th('Fayda Verification') ?></dt><dd><?= !empty($member['fayda_verified_at']) ? th('Verified') . ' ' . h($member['fayda_verified_at']) : th('Not verified') ?></dd></div>
        <div><dt><?= th('Face Verification') ?></dt><dd><?= !empty($member['face_verified_at']) ? th('Verified') . ' ' . h($member['face_verified_at']) : th('Not recorded') ?></dd></div>
        <div><dt><?= th('Registered') ?></dt><dd><?= h($member['created_at']) ?></dd></div>
        <?php $payoutAccount = member_payout_account($member); ?>
        <div><dt><?= th('Payout Account') ?></dt><dd><?= $payoutAccount ? h(payout_methods()[$payoutAccount['method']] . ' · ' . $payoutAccount['account'] . ' · ' . $payoutAccount['holder']) : th('No payout account saved yet.') ?></dd></div>
        <?php if (!empty($member['deleted_at'])): ?>
            <div><dt><?= th('Deleted') ?></dt><dd><?= h($member['deleted_at']) ?></dd></div>
            <div><dt><?= th('Deleted by') ?></dt><dd><?= h($member['deleted_by']) ?></dd></div>
            <div><dt><?= th('Reason') ?></dt><dd><?= h($member['delete_reason']) ?></dd></div>
        <?php endif; ?>
    </dl>
</section>

<?php if (empty($member['deleted_at'])): ?>
<section class="panel">
    <h2><?= th('Account actions') ?></h2>
    <form method="post" class="quick-actions">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="status">
        <input type="hidden" name="status" value="<?= $member['status'] === 'active' ? 'inactive' : 'active' ?>">
        <button class="btn secondary" type="submit"><?= $member['status'] === 'active' ? th('Deactivate member') : th('Reactivate member') ?></button>
    </form>
    <form method="post" class="quick-actions">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="vip">
        <button class="btn secondary" type="submit"><?= !empty($member['is_vip']) ? th('Remove VIP status') : th('Assign VIP status') ?></button>
    </form>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="delete">
        <label for="reason"><?= th('Deletion reason') ?></label>
        <input id="reason" name="reason" required>
        <p><button class="btn danger" type="submit" data-confirm="<?= th('Soft-delete this member? Financial records will be kept.') ?>"><?= th('Soft delete member') ?></button></p>
    </form>
</section>
<?php else: ?>
<section class="panel">
    <h2><?= th('Deleted member actions') ?></h2>
    <form method="post" class="quick-actions">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="restore">
        <button class="btn" type="submit"><?= th('Restore member') ?></button>
    </form>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="purge">
        <button class="btn danger" type="submit" data-confirm="<?= th('Permanently delete this member? This is blocked if financial records exist.') ?>"><?= th('Permanently delete') ?></button>
    </form>
</section>
<?php endif; ?>

<section class="panel">
    <h2><?= th('Equbs joined') ?></h2>
    <?php if (!$equbs): ?><p class="empty"><?= th('This member has not joined any Equb.') ?></p><?php endif; ?>
    <?php foreach ($equbs as $equb): ?>
        <p><a class="btn secondary btn-sm" href="equb.php?id=<?= h(equb_public_id($equb)) ?>"><?= h($equb['name']) ?></a> · <?= h(t_status($equb['status'])) ?> · <?= th('joined') ?> <?= h($equb['joined_at']) ?></p>
    <?php endforeach; ?>
</section>
<section class="panel">
    <h2><?= th('Transaction, contribution, and payment history') ?></h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th><?= th('ID') ?></th><th><?= th('Equb') ?></th><th><?= th('Type') ?></th><th><?= th('Amount') ?></th><th><?= th('Status') ?></th><th><?= th('Date') ?></th></tr></thead>
            <tbody>
            <?php if (!$txns): ?><tr><td colspan="6" class="empty"><?= th('No transactions.') ?></td></tr><?php endif; ?>
            <?php foreach ($txns as $txn): ?>
                <tr>
                    <td><a class="btn secondary btn-sm" href="transaction.php?id=<?= h(txn_public_id($txn)) ?>"><?= h($txn['txn_code']) ?></a></td>
                    <td><?= h($txn['equb_name'] ?: '—') ?></td>
                    <td><?= h(t_status($txn['type'])) ?></td>
                    <td><?= h(money_format_minor((int) $txn['amount'])) ?></td>
                    <td><span class="badge <?= h($txn['status']) ?>"><?= h(t_status($txn['status'])) ?></span></td>
                    <td><?= h($txn['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<section class="panel">
    <h2><?= th('Account activity log') ?></h2>
    <?php if (!$activity): ?><p class="empty"><?= th('No activity recorded.') ?></p><?php endif; ?>
    <ul class="timeline">
        <?php foreach ($activity as $row): ?>
            <li><strong><?= h(t_action($row['action'])) ?></strong> · <?= h(t((string) $row['details'])) ?><br><span class="muted"><?= h($row['created_at']) ?></span></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php dash_end(); ?>
