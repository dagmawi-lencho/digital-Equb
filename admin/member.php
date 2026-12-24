<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM members WHERE id = ?');
$stmt->execute([$id]);
$member = $stmt->fetch();
if (!$member) {
    flash_set('error', 'Member not found.');
    redirect('members.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'status') {
        $status = ($_POST['status'] ?? '') === 'active' ? 'active' : 'inactive';
        db()->prepare('UPDATE members SET status = ? WHERE id = ?')->execute([$status, $id]);
        audit_log('member_status', 'member', $id, 'Status set to ' . $status);
        flash_set('success', 'Member status updated.');
    } elseif ($action === 'vip') {
        $vip = !empty($member['is_vip']) ? 0 : 1;
        db()->prepare('UPDATE members SET is_vip = ?, vip_since = ? WHERE id = ?')->execute([$vip, $vip ? date('c') : null, $id]);
        audit_log('member_vip', 'member', $id, $vip ? 'VIP assigned' : 'VIP removed');
        flash_set('success', $vip ? 'VIP status assigned. This does not grant admin access.' : 'VIP status removed.');
    } elseif ($action === 'delete') {
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($reason === '') {
            flash_set('error', 'A deletion reason is required.');
        } else {
            db()->prepare('UPDATE members SET deleted_at = ?, deleted_by = ?, delete_reason = ?, status = ? WHERE id = ?')
                ->execute([date('c'), 'admin:' . (int) $_SESSION['admin_id'], $reason, 'inactive', $id]);
            audit_log('member_deleted', 'member', $id, $reason);
            flash_set('success', 'Member soft-deleted. Financial records were retained.');
            redirect('members.php?view=deleted');
        }
    } elseif ($action === 'restore') {
        db()->prepare('UPDATE members SET deleted_at = NULL, deleted_by = NULL, delete_reason = NULL, status = ? WHERE id = ?')->execute(['active', $id]);
        audit_log('member_restored', 'member', $id, 'Member restored');
        flash_set('success', 'Member restored.');
    } elseif ($action === 'purge') {
        $txnCount = (int) query_value('SELECT COUNT(*) FROM transactions WHERE member_id = ?', [$id]);
        if ($txnCount > 0) {
            flash_set('error', 'This member has financial records and cannot be permanently deleted.');
        } else {
            db()->prepare('DELETE FROM equb_members WHERE member_id = ?')->execute([$id]);
            db()->prepare('DELETE FROM activity_logs WHERE member_id = ?')->execute([$id]);
            db()->prepare('DELETE FROM members WHERE id = ?')->execute([$id]);
            audit_log('member_purged', 'member', $id, 'Member permanently deleted');
            flash_set('success', 'Member permanently deleted.');
            redirect('members.php?view=deleted');
        }
    }
    redirect('member.php?id=' . $id);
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
        <p class="muted">Member ID <?= (int) $member['id'] ?> · FAN <?= h(mask_fan($member['fan'])) ?></p>
    </div>
    <div class="quick-actions">
        <?php if (empty($member['deleted_at'])): ?>
            <a class="btn secondary" href="member-edit.php?id=<?= $id ?>">Edit Member</a>
            <a class="btn secondary" href="transactions.php?member_id=<?= $id ?>">View Transactions</a>
        <?php endif; ?>
    </div>
</div>
<section class="detail-card profile-hero">
    <?php if ($photo): ?><img src="<?= h($photo) ?>" alt="Profile photo"><?php else: ?><div class="avatar"></div><?php endif; ?>
    <dl class="dl-grid">
        <div><dt>Full Name</dt><dd><?= h($member['full_name']) ?></dd></div>
        <div><dt>Amharic Name</dt><dd><?= h($member['full_name_am'] ?: '—') ?></dd></div>
        <div><dt>Phone</dt><dd><?= h($member['phone'] ?: '—') ?></dd></div>
        <div><dt>Email</dt><dd><?= h($member['email'] ?: '—') ?></dd></div>
        <div><dt>Address</dt><dd><?= h($member['address'] ?: '—') ?></dd></div>
        <div><dt>Date of birth</dt><dd><?= h($member['dob'] ?: '—') ?></dd></div>
        <div><dt>Account Status</dt><dd><span class="badge <?= h($member['deleted_at'] ? 'deleted' : $member['status']) ?>"><?= h($member['deleted_at'] ? 'deleted' : $member['status']) ?></span></dd></div>
        <div><dt>VIP Status</dt><dd><?= !empty($member['is_vip']) ? 'VIP since ' . h($member['vip_since']) : 'Regular member' ?></dd></div>
        <div><dt>Fayda Verification</dt><dd><?= !empty($member['fayda_verified_at']) ? 'Verified on ' . h($member['fayda_verified_at']) : 'Not verified' ?></dd></div>
        <div><dt>Face Verification</dt><dd><?= !empty($member['face_verified_at']) ? 'Verified on ' . h($member['face_verified_at']) : 'Not recorded' ?></dd></div>
        <div><dt>Registered</dt><dd><?= h($member['created_at']) ?></dd></div>
        <?php if (!empty($member['deleted_at'])): ?>
            <div><dt>Deleted</dt><dd><?= h($member['deleted_at']) ?></dd></div>
            <div><dt>Deleted by</dt><dd><?= h($member['deleted_by']) ?></dd></div>
            <div><dt>Reason</dt><dd><?= h($member['delete_reason']) ?></dd></div>
        <?php endif; ?>
    </dl>
</section>

<?php if (empty($member['deleted_at'])): ?>
<section class="panel">
    <h2>Account actions</h2>
    <form method="post" class="quick-actions">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="status">
        <input type="hidden" name="status" value="<?= $member['status'] === 'active' ? 'inactive' : 'active' ?>">
        <button class="btn secondary" type="submit"><?= $member['status'] === 'active' ? 'Deactivate member' : 'Reactivate member' ?></button>
    </form>
    <form method="post" class="quick-actions">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="vip">
        <button class="btn secondary" type="submit"><?= !empty($member['is_vip']) ? 'Remove VIP status' : 'Assign VIP status' ?></button>
    </form>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="delete">
        <label for="reason">Deletion reason</label>
        <input id="reason" name="reason" required>
        <p><button class="btn danger" type="submit" data-confirm="Soft-delete this member? Financial records will be kept.">Soft delete member</button></p>
    </form>
</section>
<?php else: ?>
<section class="panel">
    <h2>Deleted member actions</h2>
    <form method="post" class="quick-actions">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="restore">
        <button class="btn" type="submit">Restore member</button>
    </form>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="purge">
        <button class="btn danger" type="submit" data-confirm="Permanently delete this member? This is blocked if financial records exist.">Permanently delete</button>
    </form>
</section>
<?php endif; ?>

<section class="panel">
    <h2>Equbs joined</h2>
    <?php if (!$equbs): ?><p class="empty">This member has not joined any Equb.</p><?php endif; ?>
    <?php foreach ($equbs as $equb): ?>
        <p><a href="equb.php?id=<?= (int) $equb['id'] ?>"><?= h($equb['name']) ?></a> · <?= h($equb['status']) ?> · joined <?= h($equb['joined_at']) ?></p>
    <?php endforeach; ?>
</section>
<section class="panel">
    <h2>Transaction, contribution, and payment history</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Equb</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php if (!$txns): ?><tr><td colspan="6" class="empty">No transactions.</td></tr><?php endif; ?>
            <?php foreach ($txns as $txn): ?>
                <tr>
                    <td><a href="transaction.php?id=<?= (int) $txn['id'] ?>"><?= h($txn['txn_code']) ?></a></td>
                    <td><?= h($txn['equb_name'] ?: '—') ?></td>
                    <td><?= h($txn['type']) ?></td>
                    <td><?= h(money_format_minor((int) $txn['amount'])) ?></td>
                    <td><span class="badge <?= h($txn['status']) ?>"><?= h($txn['status']) ?></span></td>
                    <td><?= h($txn['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<section class="panel">
    <h2>Account activity log</h2>
    <?php if (!$activity): ?><p class="empty">No activity recorded.</p><?php endif; ?>
    <ul class="timeline">
        <?php foreach ($activity as $row): ?>
            <li><strong><?= h($row['action']) ?></strong> · <?= h($row['details']) ?><br><span class="muted"><?= h($row['created_at']) ?></span></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php dash_end(); ?>
