<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$member = require_member();
$id = (int) $member['id'];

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

dash_start('Overview', 'user', 'index.php');
?>
<section class="hero-panel">
    <?php if ($photo): ?>
        <img src="<?= h($photo) ?>" alt="Profile photo">
    <?php else: ?>
        <div class="hero-avatar"><?= h($initials) ?></div>
    <?php endif; ?>
    <div>
        <h1>Welcome, <?= h($member['full_name']) ?></h1>
        <p>Member ID <?= $id ?> · <?= !empty($member['is_vip']) ? 'VIP member' : 'Regular member' ?> · Next contribution <?= h(ui_date($nextDue)) ?></p>
    </div>
    <div class="hero-actions">
        <a class="btn" href="equbs.php?status=joined">My Equbs</a>
        <a class="btn secondary" href="transactions.php">Transactions</a>
    </div>
</section>
<div class="stat-grid">
    <article class="stat-card"><span>Active Equbs</span><strong><?= $active ?></strong></article>
    <article class="stat-card"><span>Joined Equbs</span><strong><?= $joined ?></strong></article>
    <article class="stat-card"><span>Completed Equbs</span><strong><?= $completed ?></strong></article>
    <article class="stat-card"><span>Canceled Equbs</span><strong><?= $canceled ?></strong></article>
    <article class="stat-card"><span>Total Contributions</span><strong><?= h(money_format_minor($contributions)) ?></strong></article>
    <article class="stat-card"><span>Total Payouts</span><strong><?= h(money_format_minor($payouts)) ?></strong></article>
    <article class="stat-card"><span>Pending Payments</span><strong><?= $pending ?></strong></article>
    <article class="stat-card"><span>Upcoming Contribution</span><strong><?= h(ui_date($nextDue)) ?></strong></article>
</div>
<div class="section-title">
    <div>
        <h2>Your Equbs</h2>
        <p class="muted">Open a circle to see members, due dates, and payments.</p>
    </div>
    <a class="btn secondary btn-sm" href="equbs.php?status=joined">See all</a>
</div>
<?php if (!$myEqubs): ?>
    <div class="empty-card">You have not joined an Equb yet. Open Joined Equbs to see circles you can join.</div>
<?php else: ?>
    <div class="equb-grid">
        <?php foreach ($myEqubs as $equb): ?>
            <?php
            $count = equb_member_count((int) $equb['id']);
            $fill = equb_fill_percent((int) $equb['id'], (int) $equb['total_members']);
            ?>
            <article class="equb-card">
                <div class="equb-card-top">
                    <span class="badge <?= h($equb['status']) ?>"><?= h($equb['status']) ?></span>
                    <span class="muted"><?= h(equb_frequency_label($equb['contribution_frequency'])) ?></span>
                </div>
                <h3><?= h($equb['name']) ?></h3>
                <p class="equb-amount"><?= h(money_format_minor((int) $equb['contribution_amount'])) ?><span>Contribution amount</span></p>
                <div class="progress-track"><span style="width: <?= $fill ?>%"></span></div>
                <div class="equb-meta">
                    <div><span>Members</span><strong><?= $count ?> / <?= (int) $equb['total_members'] ?></strong></div>
                    <div><span>Next due</span><strong><?= h(ui_date(equb_next_due_date($equb, (string) $equb['joined_at'], member_paid_contribution_count((int) $equb['id'], $id)))) ?></strong></div>
                </div>
                <a class="btn" href="equb.php?id=<?= (int) $equb['id'] ?>">Open Equb</a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<div class="grid-2">
    <section class="panel">
        <h2>Recent activity</h2>
        <?php if (!$activity): ?><p class="empty">No recent activity yet.</p><?php endif; ?>
        <div class="list-stack">
            <?php foreach ($activity as $row): ?>
                <div class="list-row">
                    <div><strong><?= h($row['action']) ?></strong><span class="muted"><?= h($row['details']) ?></span></div>
                    <span class="muted small"><?= h(ui_date($row['created_at'])) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="panel">
        <h2>Recent transactions</h2>
        <?php if (!$recentTxns): ?><p class="empty">No transactions yet.</p><?php endif; ?>
        <div class="list-stack">
            <?php foreach ($recentTxns as $txn): ?>
                <div class="list-row">
                    <div>
                        <strong><?= h($txn['txn_code']) ?></strong>
                        <span class="muted"><?= h(money_format_minor((int) $txn['amount'])) ?> · <?= h($txn['status']) ?></span>
                    </div>
                    <a class="btn secondary btn-sm" href="transaction.php?id=<?= (int) $txn['id'] ?>">View</a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<?php dash_end(); ?>
