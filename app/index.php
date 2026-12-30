<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$member = require_member();
$id = (int) $member['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    $drawId = (int) ($_POST['draw_id'] ?? 0);
    if ($action === 'celebration_seen') {
        if ($drawId > 0) {
            mark_celebration_seen($id, $drawId);
        }
        redirect('index.php');
    }
    if ($action === 'claim_payout') {
        if ($drawId > 0) {
            mark_celebration_seen($id, $drawId);
        }
        $payoutAccount = member_payout_account($member);
        if (!$payoutAccount) {
            flash_set('error', t('Save a CBE or Telebirr payout account before claiming.'));
            redirect('payout-account.php');
        }
        try {
            claim_equb_draw($id, $drawId);
            flash_set('success', t('Payout claimed. Admin will pay you urgently to your saved account.'));
        } catch (Throwable $e) {
            flash_set('error', t($e->getMessage()));
        }
        redirect('index.php');
    }
}

$joined = (int) query_value('SELECT COUNT(*) FROM equb_members WHERE member_id = ?', [$id]);
$active = (int) query_value("SELECT COUNT(*) FROM equb_members em JOIN equbs e ON e.id = em.equb_id WHERE em.member_id = ? AND e.status = 'active'", [$id]);
$completed = (int) query_value("SELECT COUNT(*) FROM equb_members em JOIN equbs e ON e.id = em.equb_id WHERE em.member_id = ? AND e.status = 'completed'", [$id]);
$canceled = (int) query_value("SELECT COUNT(*) FROM equb_members em JOIN equbs e ON e.id = em.equb_id WHERE em.member_id = ? AND e.status = 'canceled'", [$id]);
$contributions = member_contribution_total($id);
$payouts = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE member_id = ? AND type = 'payout' AND status = 'successful'", [$id]);
$pending = (int) query_value("SELECT COUNT(*) FROM transactions WHERE member_id = ? AND status IN ('pending','processing')", [$id]);
$nextDue = null;
$activeRows = db()->prepare("SELECT e.*, em.joined_at FROM equb_members em JOIN equbs e ON e.id = em.equb_id WHERE em.member_id = ? AND e.status IN ('upcoming','active')");
$activeRows->execute([$id]);
$myEqubs = $activeRows->fetchAll();
foreach ($myEqubs as $equbRow) {
    $due = equb_next_due_date($equbRow, (string) $equbRow['joined_at'], member_paid_contribution_count((int) $equbRow['id'], $id));
    if ($nextDue === null || $due < $nextDue) {
        $nextDue = $due;
    }
}
$activity = db()->prepare('SELECT * FROM activity_logs WHERE member_id = ? ORDER BY id DESC LIMIT 8');
$activity->execute([$id]);
$activity = $activity->fetchAll();
$recentTxns = db()->prepare('SELECT t.*, e.name AS equb_name FROM transactions t LEFT JOIN equbs e ON e.id = t.equb_id WHERE t.member_id = ? ORDER BY t.id DESC LIMIT 6');
$recentTxns->execute([$id]);
$recentTxns = $recentTxns->fetchAll();
$photo = member_photo_url($member);
$initials = strtoupper(substr((string) $member['full_name'], 0, 1));
$latestDraw = member_unpaid_draw($id) ?: member_latest_draw($id);
$payoutAccount = member_payout_account($member);
$unpaidDraw = member_unpaid_draw($id);
$showCeremony = $unpaidDraw && (int) ($member['celebration_seen_draw_id'] ?? 0) !== (int) $unpaidDraw['id'];

dash_start(t('Overview'), 'user', 'index.php');
?>
<?php if ($showCeremony && $unpaidDraw): ?>
    <?= celebration_ceremony_html($member, $unpaidDraw, !$payoutAccount) ?>
<?php endif; ?>
<?php if ($unpaidDraw): ?>
<section class="congrats-card">
    <p class="ceremony-kicker"><?= th('Winner ceremony') ?></p>
    <h2><?= th('Congratulations') ?></h2>
    <p><?= h(winner_congrats_message($member, $unpaidDraw)) ?></p>
    <div class="quick-actions">
        <?php if (!$payoutAccount): ?>
            <a class="btn" href="payout-account.php"><?= th('Go claim') ?></a>
        <?php elseif (empty($unpaidDraw['claimed_at'])): ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="claim_payout">
                <input type="hidden" name="draw_id" value="<?= (int) $unpaidDraw['id'] ?>">
                <button class="btn" type="submit"><?= th('Go claim') ?></button>
            </form>
        <?php else: ?>
            <a class="btn" href="payout-account.php"><?= th('View payout account') ?></a>
        <?php endif; ?>
        <a class="btn secondary" href="equb.php?id=<?= h(equb_public_id((int) $unpaidDraw['equb_id'])) ?>"><?= th('Open Equb') ?></a>
    </div>
</section>
<?php elseif (!$payoutAccount): ?>
<section class="panel">
    <h2><?= th('Payout Account') ?></h2>
    <p class="muted"><?= th('Save a CBE or Telebirr payout account before joining an Equb.') ?></p>
    <p><a class="btn" href="payout-account.php"><?= th('Save payout account') ?></a></p>
</section>
<?php endif; ?>
<section class="hero-panel">
    <?php if ($photo): ?>
        <img src="<?= h($photo) ?>" alt="<?= th('Profile photo') ?>">
    <?php else: ?>
        <div class="hero-avatar"><?= h($initials) ?></div>
    <?php endif; ?>
    <div>
        <h1><?= h(t('Welcome, {name}', ['name' => $member['full_name']])) ?></h1>
        <p><?= th('Member ID') ?> <?= h(member_public_id($member)) ?> · <?= !empty($member['is_vip']) ? th('VIP member') : th('Regular member') ?> · <?= th('Next contribution') ?> <?= h(ui_date($nextDue)) ?></p>
    </div>
    <div class="hero-actions">
        <a class="btn" href="equbs.php?status=joined"><?= th('My Equbs') ?></a>
        <a class="btn secondary" href="transactions.php"><?= th('Transactions') ?></a>
    </div>
</section>
<div class="stat-grid">
    <article class="stat-card"><span><?= th('Active Equbs') ?></span><strong><?= $active ?></strong></article>
    <article class="stat-card"><span><?= th('Joined Equbs') ?></span><strong><?= $joined ?></strong></article>
    <article class="stat-card"><span><?= th('Completed Equbs') ?></span><strong><?= $completed ?></strong></article>
    <article class="stat-card"><span><?= th('Canceled Equbs') ?></span><strong><?= $canceled ?></strong></article>
    <article class="stat-card"><span><?= th('Total Contributions') ?></span><strong><?= h(money_format_minor($contributions)) ?></strong></article>
    <article class="stat-card"><span><?= th('Total Payouts') ?></span><strong><?= h(money_format_minor($payouts)) ?></strong></article>
    <article class="stat-card"><span><?= th('Pending Payments') ?></span><strong><?= $pending ?></strong></article>
    <article class="stat-card"><span><?= th('Upcoming Contribution') ?></span><strong><?= h(ui_date($nextDue)) ?></strong></article>
</div>
<div class="section-title">
    <div>
        <h2><?= th('Your Equbs') ?></h2>
        <p class="muted"><?= th('Open a circle to see members, due dates, and payments.') ?></p>
    </div>
    <a class="btn secondary btn-sm" href="equbs.php?status=joined"><?= th('See all') ?></a>
</div>
<?php if (!$myEqubs): ?>
    <div class="empty-card"><?= th('You have not joined an Equb yet. Open Joined Equbs to see circles you can join.') ?></div>
<?php else: ?>
    <div class="equb-grid">
        <?php foreach ($myEqubs as $equb): ?>
            <?php
            $count = equb_member_count((int) $equb['id']);
            $fill = equb_fill_percent((int) $equb['id'], (int) $equb['total_members']);
            ?>
            <article class="equb-card">
                <div class="equb-card-top">
                    <span class="badge <?= h($equb['status']) ?>"><?= h(t_status($equb['status'])) ?></span>
                    <span class="muted"><?= h(equb_frequency_label($equb['contribution_frequency'])) ?></span>
                </div>
                <h3><?= h($equb['name']) ?></h3>
                <p class="equb-amount"><?= h(money_format_minor((int) $equb['contribution_amount'])) ?><span><?= th('Contribution amount') ?></span></p>
                <div class="progress-track"><span style="width: <?= $fill ?>%"></span></div>
                <div class="equb-meta">
                    <div><span><?= th('Members') ?></span><strong><?= $count ?> / <?= (int) $equb['total_members'] ?></strong></div>
                    <div><span><?= th('Next due') ?></span><strong><?= h(ui_date(equb_next_due_date($equb, (string) $equb['joined_at'], member_paid_contribution_count((int) $equb['id'], $id)))) ?></strong></div>
                </div>
                <?php
                $dueState = member_contribution_due_state($equb, $id, (string) $equb['joined_at']);
                if (!empty($dueState['payable'])):
                ?>
                    <button class="btn" type="button" data-open-join="pay-modal-<?= (int) $equb['id'] ?>"><?= th('Pay contribution') ?></button>
                <?php endif; ?>
                <a class="btn<?= !empty($dueState['payable']) ? ' secondary' : '' ?>" href="equb.php?id=<?= h(equb_public_id($equb)) ?>"><?= th('Open Equb') ?></a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<div class="grid-2">
    <section class="panel">
        <h2><?= th('Recent activity') ?></h2>
        <?php if (!$activity): ?><p class="empty"><?= th('No recent activity yet.') ?></p><?php endif; ?>
        <div class="list-stack">
            <?php foreach ($activity as $row): ?>
                <div class="list-row">
                    <div><strong><?= h(t_action($row['action'])) ?></strong><span class="muted"><?= h(t((string) $row['details'])) ?></span></div>
                    <span class="muted small"><?= h(ui_date($row['created_at'])) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="panel">
        <h2><?= th('Recent transactions') ?></h2>
        <?php if (!$recentTxns): ?><p class="empty"><?= th('No transactions yet.') ?></p><?php endif; ?>
        <div class="list-stack">
            <?php foreach ($recentTxns as $txn): ?>
                <div class="list-row">
                    <div>
                        <strong><?= h($txn['txn_code']) ?></strong>
                        <span class="muted"><?= h(money_format_minor((int) $txn['amount'])) ?> · <?= h(t_status($txn['status'])) ?></span>
                    </div>
                    <a class="btn secondary btn-sm" href="transaction.php?id=<?= h(txn_public_id($txn)) ?>"><?= th('View') ?></a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<?php dash_end(); ?
hikma mustefa ali leyla
