<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$member = require_member();
$id = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $equbStmt = db()->prepare("SELECT * FROM equbs WHERE id = ? AND status IN ('upcoming','active')");
    $equbStmt->execute([$id]);
    $joinEqub = $equbStmt->fetch();
    $method = trim((string) ($_POST['payment_method'] ?? ''));
    $reference = trim((string) ($_POST['reference_no'] ?? ''));
    $suffix = trim((string) ($_POST['account_suffix'] ?? ''));
    if (!$joinEqub) {
        flash_set('error', 'That Equb is not open for joining.');
    } elseif (!join_agreement_accepted()) {
        remember_join_modal($id, 'Read and accept the Equb agreement before joining.');
        flash_set('error', 'Read and accept the Equb agreement before joining.');
    } elseif ($method === '' || $reference === '') {
        remember_join_modal($id, 'Pay the first contribution with Telebirr or CBE, then enter the receipt number.');
        flash_set('error', 'Pay the first contribution with Telebirr or CBE, then enter the receipt number.');
    } else {
        try {
            join_equb_with_verified_payment($joinEqub, (int) $member['id'], $method, $reference, $suffix);
            flash_set('success', 'Payment verified. You joined ' . $joinEqub['name'] . ' and the first contribution is recorded.');
        } catch (Throwable $e) {
            remember_join_modal($id, $e->getMessage());
            flash_set('error', $e->getMessage());
        }
    }
    redirect('equb.php?id=' . $id);
}

$stmt = db()->prepare('SELECT * FROM equbs WHERE id = ?');
$stmt->execute([$id]);
$equb = $stmt->fetch();
if (!$equb) {
    flash_set('error', 'Equb not found.');
    redirect('equbs.php');
}

$membership = db()->prepare('SELECT * FROM equb_members WHERE equb_id = ? AND member_id = ?');
$membership->execute([$id, (int) $member['id']]);
$membership = $membership->fetch();
$isOpen = in_array($equb['status'], ['upcoming', 'active'], true);
if (!$membership && !$isOpen) {
    flash_set('error', 'You can only view Equbs you joined.');
    redirect('equbs.php');
}

$members = db()->prepare('SELECT m.full_name, em.joined_at FROM equb_members em JOIN members m ON m.id = em.member_id WHERE em.equb_id = ? AND m.deleted_at IS NULL');
$members->execute([$id]);
$members = $members->fetchAll();
$txns = [];
$myContrib = 0;
$myPayout = 0;
$refunds = 0;
$nextDue = null;
if ($membership) {
    $txnStmt = db()->prepare('SELECT * FROM transactions WHERE equb_id = ? AND member_id = ? ORDER BY id DESC');
    $txnStmt->execute([$id, (int) $member['id']]);
    $txns = $txnStmt->fetchAll();
    $myContrib = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE equb_id = ? AND member_id = ? AND type = 'contribution' AND status = 'successful'", [$id, (int) $member['id']]);
    $myPayout = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE equb_id = ? AND member_id = ? AND type = 'payout' AND status = 'successful'", [$id, (int) $member['id']]);
    $refunds = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE equb_id = ? AND member_id = ? AND type = 'refund' AND status = 'successful'", [$id, (int) $member['id']]);
    $nextDue = equb_next_due_date($equb, (string) $membership['joined_at'], member_paid_contribution_count($id, (int) $member['id']));
}
$count = count($members);
$fill = equb_fill_percent($id, (int) $equb['total_members']);
$draws = equb_draws_for($id);

dash_start($equb['name'], 'user', 'equb.php');
?>
<div class="page-head">
    <div>
        <h1><?= h($equb['name']) ?></h1>
        <p class="muted"><?= h($equb['status']) ?><?= $membership ? ' · joined ' . h(ui_date($membership['joined_at'])) : ' · open for joining' ?></p>
    </div>
    <a class="btn secondary" href="equbs.php?status=joined">Back to Equbs</a>
</div>
<div class="stat-grid">
    <article class="stat-card"><span>Contribution</span><strong><?= h(money_format_minor((int) $equb['contribution_amount'])) ?></strong></article>
    <article class="stat-card"><span>Your contributions</span><strong><?= h(money_format_minor($myContrib)) ?></strong></article>
    <article class="stat-card"><span>Your payouts</span><strong><?= h(money_format_minor($myPayout)) ?></strong></article>
    <article class="stat-card"><span>Next contribution</span><strong><?= h(ui_date($nextDue)) ?></strong></article>
</div>
<section class="detail-card">
    <div class="equb-card-top">
        <h2>Equb progress</h2>
        <span class="badge <?= h($equb['status']) ?>"><?= h($equb['status']) ?></span>
    </div>
    <div class="progress-track" style="margin: 12px 0;"><span style="width: <?= $fill ?>%"></span></div>
    <p><?= $count ?> of <?= (int) $equb['total_members'] ?> members · <?= h(equb_frequency_label($equb['contribution_frequency'])) ?> contributions</p>
    <p>Payout schedule: <?= h(equb_frequency_label($equb['payout_frequency'] ?: $equb['contribution_frequency'])) ?></p>
    <p>Start / end: <?= h(ui_date($equb['start_date'])) ?> → <?= h(ui_date($equb['end_date'])) ?></p>
    <p>First payment: due when joining. Late penalty: <?= h(fee_label($equb['late_fee_type'] ?? 'fixed', (int) ($equb['late_fee_value'] ?? 0))) ?>. Admin commission: <?= h(fee_label($equb['commission_type'] ?? 'fixed', (int) ($equb['commission_value'] ?? 0))) ?>.</p>
    <?php if ($equb['status'] === 'completed'): ?><p>Completed on <?= h(ui_date($equb['completed_at'])) ?>.</p><?php endif; ?>
    <?php if ($equb['status'] === 'canceled'): ?>
        <p>Canceled on <?= h(ui_date($equb['canceled_at'])) ?>. Reason: <?= h($equb['cancel_reason']) ?></p>
        <p>Refunds received: <?= h(money_format_minor($refunds)) ?>. Outstanding obligations remain visible until a refund is recorded.</p>
    <?php endif; ?>
</section>
<?php if (!$membership): ?>
<section class="form-card">
    <h2>Join this Equb</h2>
    <p class="muted">The first contribution of <?= h(money_format_minor((int) $equb['contribution_amount'])) ?> is due when you join. Review the agreement, then pay with Telebirr or CBE.</p>
    <?php render_join_open_button($equb); ?>
</section>
<?php
$reopenJoin = take_join_modal_reopen() === (int) $equb['id'];
render_join_payment_modal($equb, $reopenJoin, $reopenJoin ? take_join_modal_error() : '');
?>
<?php endif; ?>
<section class="panel">
    <h2>Draw history</h2>
    <?php if (!$draws): ?><p class="empty">No winner has been drawn yet.</p><?php endif; ?>
    <?php foreach ($draws as $draw): ?>
        <div class="member-row">
            <strong><?= h($draw['full_name']) ?></strong>
            <span class="muted">Drawn <?= h(ui_date($draw['drawn_at'])) ?></span>
        </div>
    <?php endforeach; ?>
</section>
<section class="panel">
    <h2>Members</h2>
    <?php foreach ($members as $row): ?>
        <div class="member-row">
            <strong><?= h($row['full_name']) ?></strong>
            <span class="muted">Joined <?= h(ui_date($row['joined_at'])) ?></span>
        </div>
    <?php endforeach; ?>
</section>
<?php if ($membership): ?>
<section class="panel">
    <h2>Contribution and payout history</h2>
    <?php if (!$txns): ?><p class="empty">No payments recorded for you in this Equb.</p><?php endif; ?>
    <?php foreach ($txns as $txn): ?>
        <div class="list-row">
            <div>
                <strong><?= h($txn['txn_code']) ?></strong>
                <span class="muted"><?= h($txn['type']) ?> · <?= h(money_format_minor((int) $txn['amount'])) ?> · <?= h($txn['status']) ?></span>
            </div>
            <a class="btn secondary btn-sm" href="transaction.php?id=<?= (int) $txn['id'] ?>">View receipt</a>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<?php dash_end(); ?>
