<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$member = require_member();
$id = resolve_equb_id($_GET['id'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $equbStmt = db()->prepare("SELECT * FROM equbs WHERE id = ? AND status IN ('upcoming','active')");
    $equbStmt->execute([$id]);
    $joinEqub = $equbStmt->fetch();
    $method = trim((string) ($_POST['payment_method'] ?? ''));
    $reference = trim((string) ($_POST['reference_no'] ?? ''));
    $suffix = trim((string) ($_POST['account_suffix'] ?? ''));
    if (!$joinEqub) {
        flash_set('error', t('That Equb is not open for joining.'));
    } elseif (!member_payout_account($member)) {
        flash_set('error', t('Save a CBE or Telebirr payout account before joining an Equb.'));
        redirect('payout-account.php?next=join&equb=' . rawurlencode(equb_public_id($id)));
    } elseif (!join_agreement_accepted()) {
        remember_join_modal($id, 'Read and accept the Equb agreement before joining.');
        flash_set('error', t('Read and accept the Equb agreement before joining.'));
    } elseif ($method === '' || $reference === '') {
        remember_join_modal($id, 'Pay the first contribution with Telebirr or CBE, then enter the receipt number.');
        flash_set('error', t('Pay the first contribution with Telebirr or CBE, then enter the receipt number.'));
    } else {
        try {
            join_equb_with_verified_payment($joinEqub, (int) $member['id'], $method, $reference, $suffix);
            flash_set('success', t('Payment verified. You joined {name} and the first contribution is recorded.', ['name' => $joinEqub['name']]));
        } catch (Throwable $e) {
            remember_join_modal($id, $e->getMessage());
            flash_set('error', t($e->getMessage()));
        }
    }
    redirect('equb.php?id=' . rawurlencode(equb_public_id($id)));
}

$stmt = db()->prepare('SELECT * FROM equbs WHERE id = ?');
$stmt->execute([$id]);
$equb = $stmt->fetch();
if (!$equb) {
    flash_set('error', t('Equb not found.'));
    redirect('equbs.php');
}

$membership = db()->prepare('SELECT * FROM equb_members WHERE equb_id = ? AND member_id = ?');
$membership->execute([$id, (int) $member['id']]);
$membership = $membership->fetch();
$isOpen = in_array($equb['status'], ['upcoming', 'active'], true);
if (!$membership && !$isOpen) {
    flash_set('error', t('You can only view Equbs you joined.'));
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
$drawCandidates = $membership ? equb_draw_candidates($id) : [];

dash_start($equb['name'], 'user', 'equb.php');
?>
<div class="page-head">
    <div>
        <h1><?= h($equb['name']) ?></h1>
        <p class="muted"><?= h(t_status($equb['status'])) ?><?= $membership ? ' · ' . th('joined') . ' ' . h(ui_date($membership['joined_at'])) : ' · ' . th('open for joining') ?></p>
    </div>
    <div class="hero-actions">
        <?php
        $dueState = $membership ? member_contribution_due_state($equb, (int) $member['id'], (string) $membership['joined_at']) : [];
        if (!empty($dueState['payable'])):
        ?>
            <button class="btn" type="button" data-open-join="pay-modal-<?= (int) $equb['id'] ?>"><?= th('Pay contribution') ?></button>
        <?php endif; ?>
        <a class="btn secondary" href="equbs.php?status=joined"><?= th('Back to Equbs') ?></a>
    </div>
</div>
<div class="stat-grid">
    <article class="stat-card"><span><?= th('Contribution') ?></span><strong><?= h(money_format_minor((int) $equb['contribution_amount'])) ?></strong></article>
    <article class="stat-card"><span><?= th('Your contributions') ?></span><strong><?= h(money_format_minor($myContrib)) ?></strong></article>
    <article class="stat-card"><span><?= th('Your payouts') ?></span><strong><?= h(money_format_minor($myPayout)) ?></strong></article>
    <article class="stat-card"><span><?= th('Next contribution') ?></span><strong><?= h(ui_date($nextDue)) ?></strong></article>
</div>
<section class="detail-card">
    <div class="equb-card-top">
        <h2><?= th('Equb progress') ?></h2>
        <span class="badge <?= h($equb['status']) ?>"><?= h(t_status($equb['status'])) ?></span>
    </div>
    <div class="progress-track" style="margin: 12px 0;"><span style="width: <?= $fill ?>%"></span></div>
    <p><?= h(t('{count} of {total} members · {frequency} contributions', ['count' => $count, 'total' => (int) $equb['total_members'], 'frequency' => equb_frequency_label($equb['contribution_frequency'])])) ?></p>
    <p><?= th('Payout schedule') ?>: <?= h(equb_frequency_label($equb['payout_frequency'] ?: $equb['contribution_frequency'])) ?></p>
    <p><?= th('Next payout date') ?>: <?= h(ui_date(equb_next_payout_date($equb, count($draws)))) ?></p>
    <p><?= th('Start / end') ?>: <?= h(ui_date($equb['start_date'])) ?> → <?= h(ui_date($equb['end_date'])) ?></p>
    <p><?= th('First payment') ?>: <?= th('due when joining') ?>. <?= th('Late penalty') ?>: <?= h(fee_label($equb['late_fee_type'] ?? 'fixed', (int) ($equb['late_fee_value'] ?? 0))) ?>. <?= th('Admin commission') ?>: <?= h(fee_label($equb['commission_type'] ?? 'fixed', (int) ($equb['commission_value'] ?? 0))) ?>.</p>
    <?php if ($equb['status'] === 'completed'): ?><p><?= h(t('Completed on {date}.', ['date' => ui_date($equb['completed_at'])])) ?></p><?php endif; ?>
    <?php if ($equb['status'] === 'canceled'): ?>
        <p><?= h(t('Canceled on {date}. Reason: {reason}', ['date' => ui_date($equb['canceled_at']), 'reason' => (string) $equb['cancel_reason']])) ?></p>
        <p><?= h(t('Refunds received: {amount}. Outstanding obligations remain visible until a refund is recorded.', ['amount' => money_format_minor($refunds)])) ?></p>
    <?php endif; ?>
</section>
<?php if (!$membership): ?>
<section class="form-card">
    <h2><?= th('Join this Equb') ?></h2>
    <p class="muted"><?= h(t('The first contribution of {amount} is due when you join. Review the agreement, then pay with Telebirr or CBE.', ['amount' => money_format_minor((int) $equb['contribution_amount'])])) ?></p>
    <?php if (!member_payout_account($member)): ?>
        <p class="muted"><?= th('Save a CBE or Telebirr payout account before joining an Equb.') ?></p>
    <?php endif; ?>
    <?php render_join_open_button($equb); ?>
</section>
<?php
if (member_payout_account($member)) {
    $reopenJoin = take_join_modal_reopen() === (int) $equb['id'];
    render_join_payment_modal($equb, $reopenJoin, $reopenJoin ? take_join_modal_error() : '');
}
?>
<?php endif; ?>
<?php if ($membership): ?>
<?= equb_draw_spinner_html($equb, $drawCandidates, $draws, false) ?>
<?php endif; ?>
<section class="panel">
    <h2><?= th('Draw history') ?></h2>
    <?php if (!$draws): ?><p class="empty"><?= th('No winner has been drawn yet.') ?></p><?php endif; ?>
    <?php foreach ($draws as $draw): ?>
        <div class="member-row">
            <strong><?= h($draw['full_name']) ?></strong>
            <span class="muted"><?= th('Drawn') ?> <?= h(ui_date($draw['drawn_at'])) ?></span>
        </div>
    <?php endforeach; ?>
</section>
<section class="panel">
    <h2><?= th('Members') ?></h2>
    <?php foreach ($members as $row): ?>
        <div class="member-row">
            <strong><?= h($row['full_name']) ?></strong>
            <span class="muted"><?= th('Joined') ?> <?= h(ui_date($row['joined_at'])) ?></span>
        </div>
    <?php endforeach; ?>
</section>
<?php if ($membership): ?>
<section class="panel">
    <h2><?= th('Contribution and payout history') ?></h2>
    <?php if (!$txns): ?><p class="empty"><?= th('No payments recorded for you in this Equb.') ?></p><?php endif; ?>
    <?php foreach ($txns as $txn): ?>
        <div class="list-row">
            <div>
                <strong><?= h($txn['txn_code']) ?></strong>
                <span class="muted"><?= h(t_status($txn['type'])) ?> · <?= h(money_format_minor((int) $txn['amount'])) ?> · <?= h(t_status($txn['status'])) ?></span>
            </div>
            <a class="btn secondary btn-sm" href="transaction.php?id=<?= h(txn_public_id($txn)) ?>"><?= th('View receipt') ?></a>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<?php dash_end(); ?>
