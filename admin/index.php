<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$stats = [
    'Total Members' => (int) query_value('SELECT COUNT(*) FROM members WHERE deleted_at IS NULL'),
    'Active Members' => (int) query_value("SELECT COUNT(*) FROM members WHERE status = 'active' AND deleted_at IS NULL"),
    'Inactive Members' => (int) query_value("SELECT COUNT(*) FROM members WHERE status != 'active' AND deleted_at IS NULL"),
    'VIP Members' => (int) query_value('SELECT COUNT(*) FROM members WHERE is_vip = 1 AND deleted_at IS NULL'),
    'Total Equbs' => (int) query_value('SELECT COUNT(*) FROM equbs'),
    'Active Equbs' => (int) query_value("SELECT COUNT(*) FROM equbs WHERE status = 'active'"),
    'Upcoming Equbs' => (int) query_value("SELECT COUNT(*) FROM equbs WHERE status = 'upcoming'"),
    'Completed Equbs' => (int) query_value("SELECT COUNT(*) FROM equbs WHERE status = 'completed'"),
    'Canceled Equbs' => (int) query_value("SELECT COUNT(*) FROM equbs WHERE status = 'canceled'"),
    'Total Transactions' => (int) query_value('SELECT COUNT(*) FROM transactions'),
    'Total Money Collected' => money_format_minor((int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type = 'contribution' AND status = 'successful'")),
    'Total Money Paid Out' => money_format_minor((int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type = 'payout' AND status = 'successful'")),
    'Platform Revenue' => money_format_minor((int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type = 'fee' AND status = 'successful'")),
    'Pending Payments' => (int) query_value("SELECT COUNT(*) FROM transactions WHERE status IN ('pending','processing')"),
];

$memberGrowth = db()->query("SELECT substr(created_at,1,7) AS month, COUNT(*) AS total FROM members GROUP BY month ORDER BY month")->fetchAll();
$equbGrowth = db()->query("SELECT substr(created_at,1,7) AS month, COUNT(*) AS total FROM equbs GROUP BY month ORDER BY month")->fetchAll();
$txnVolume = db()->query("SELECT substr(created_at,1,7) AS month, COALESCE(SUM(amount),0) AS total FROM transactions WHERE status = 'successful' GROUP BY month ORDER BY month")->fetchAll();
$collectVsPay = db()->query("SELECT substr(created_at,1,7) AS month,
    COALESCE(SUM(CASE WHEN type = 'contribution' AND status = 'successful' THEN amount ELSE 0 END),0) AS collected,
    COALESCE(SUM(CASE WHEN type = 'payout' AND status = 'successful' THEN amount ELSE 0 END),0) AS paid
    FROM transactions GROUP BY month ORDER BY month")->fetchAll();
$equbStatus = db()->query("SELECT status, COUNT(*) AS total FROM equbs GROUP BY status")->fetchAll();

$recentMembers = db()->query('SELECT * FROM members WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 6')->fetchAll();
$recentTxns = db()->query('SELECT t.*, m.full_name, e.name AS equb_name FROM transactions t LEFT JOIN members m ON m.id = t.member_id LEFT JOIN equbs e ON e.id = t.equb_id ORDER BY t.id DESC LIMIT 6')->fetchAll();
$recentEqubs = db()->query('SELECT * FROM equbs ORDER BY id DESC LIMIT 6')->fetchAll();
$pending = db()->query("SELECT t.*, m.full_name FROM transactions t LEFT JOIN members m ON m.id = t.member_id WHERE t.status IN ('pending','processing') ORDER BY t.id DESC LIMIT 6")->fetchAll();

function chart_labels(array $rows, string $key = 'month'): array
{
    return array_map(fn($row) => $row[$key], $rows);
}

dash_start('Overview', 'admin', 'index.php');
?>
<div class="page-head">
    <div>
        <h1>Super Admin Overview</h1>
        <p class="muted">Live platform totals from the Digital Equb database.</p>
    </div>
</div>
<div class="quick-actions">
    <a class="btn" href="equb-create.php">Create New Equb</a>
    <a class="btn secondary" href="member-add.php">Add New Member</a>
    <a class="btn secondary" href="transactions.php">View Transactions</a>
    <a class="btn secondary" href="accounts.php?kind=paying">Manage Accounts</a>
    <a class="btn secondary" href="reports.php">View Reports</a>
</div>
<div class="stat-grid">
    <?php foreach ($stats as $label => $value): ?>
        <article class="stat-card"><span><?= h($label) ?></span><strong><?= h((string) $value) ?></strong></article>
    <?php endforeach; ?>
</div>
<div class="grid-2">
    <section class="panel"><h2>Member registration growth</h2><div class="chart-box"><canvas id="memberChart"></canvas></div></section>
    <section class="panel"><h2>Equb status distribution</h2><div class="chart-box"><canvas id="statusChart"></canvas></div></section>
</div>
<div class="grid-2">
    <section class="panel"><h2>Equb creation trends</h2><div class="chart-box"><canvas id="equbChart"></canvas></div></section>
    <section class="panel"><h2>Monthly transaction volume</h2><div class="chart-box"><canvas id="txnChart"></canvas></div></section>
</div>
<section class="panel"><h2>Payment collection vs payout</h2><div class="chart-box"><canvas id="flowChart"></canvas></div></section>
<div class="grid-2">
    <section class="panel">
        <h2>Recent member registrations</h2>
        <?php if (!$recentMembers): ?><p class="empty">No members yet.</p><?php endif; ?>
        <?php foreach ($recentMembers as $member): ?>
            <p><a href="member.php?id=<?= (int) $member['id'] ?>"><?= h($member['full_name']) ?></a> <span class="muted"><?= h($member['created_at']) ?></span></p>
        <?php endforeach; ?>
    </section>
    <section class="panel">
        <h2>Recent transactions</h2>
        <?php if (!$recentTxns): ?><p class="empty">No transactions yet.</p><?php endif; ?>
        <?php foreach ($recentTxns as $txn): ?>
            <p><a href="transaction.php?id=<?= (int) $txn['id'] ?>"><?= h($txn['txn_code']) ?></a> <?= h(money_format_minor((int) $txn['amount'])) ?> <span class="badge <?= h($txn['status']) ?>"><?= h($txn['status']) ?></span></p>
        <?php endforeach; ?>
    </section>
</div>
<div class="grid-2">
    <section class="panel">
        <h2>Recently created Equbs</h2>
        <?php if (!$recentEqubs): ?><p class="empty">No Equbs created yet.</p><?php endif; ?>
        <?php foreach ($recentEqubs as $equb): ?>
            <p><a href="equb.php?id=<?= (int) $equb['id'] ?>"><?= h($equb['name']) ?></a> <span class="badge <?= h($equb['status']) ?>"><?= h($equb['status']) ?></span></p>
        <?php endforeach; ?>
    </section>
    <section class="panel">
        <h2>Pending administrative activities</h2>
        <?php if (!$pending): ?><p class="empty">No pending payments.</p><?php endif; ?>
        <?php foreach ($pending as $txn): ?>
            <p><a href="transaction.php?id=<?= (int) $txn['id'] ?>"><?= h($txn['txn_code']) ?></a> <?= h($txn['full_name'] ?: 'Unassigned') ?> · <?= h($txn['status']) ?></p>
        <?php endforeach; ?>
    </section>
</div>
<script>
window.DASH_CHARTS = {
    memberChart: { type: 'line', data: { labels: <?= json_encode(chart_labels($memberGrowth)) ?>, datasets: [{ label: 'Members', data: <?= json_encode(array_map('intval', array_column($memberGrowth, 'total'))) ?>, borderColor: '#0a4d3b', tension: 0.3 }] }, options: { maintainAspectRatio: false } },
    equbChart: { type: 'bar', data: { labels: <?= json_encode(chart_labels($equbGrowth)) ?>, datasets: [{ label: 'Equbs', data: <?= json_encode(array_map('intval', array_column($equbGrowth, 'total'))) ?>, backgroundColor: '#0f6b52' }] }, options: { maintainAspectRatio: false } },
    txnChart: { type: 'bar', data: { labels: <?= json_encode(chart_labels($txnVolume)) ?>, datasets: [{ label: 'Volume', data: <?= json_encode(array_map(fn($v) => ((int)$v)/100, array_column($txnVolume, 'total'))) ?>, backgroundColor: '#c9a227' }] }, options: { maintainAspectRatio: false } },
    flowChart: { type: 'line', data: { labels: <?= json_encode(chart_labels($collectVsPay)) ?>, datasets: [
        { label: 'Collected', data: <?= json_encode(array_map(fn($v) => ((int)$v)/100, array_column($collectVsPay, 'collected'))) ?>, borderColor: '#0a4d3b', tension: 0.3 },
        { label: 'Paid out', data: <?= json_encode(array_map(fn($v) => ((int)$v)/100, array_column($collectVsPay, 'paid'))) ?>, borderColor: '#9b2c2c', tension: 0.3 }
    ] }, options: { maintainAspectRatio: false } },
    statusChart: { type: 'doughnut', data: { labels: <?= json_encode(array_column($equbStatus, 'status')) ?>, datasets: [{ data: <?= json_encode(array_map('intval', array_column($equbStatus, 'total'))) ?>, backgroundColor: ['#0a4d3b','#c9a227','#274690','#9b2c2c','#5b6f66'] }] }, options: { maintainAspectRatio: false } }
};
</script>
<?php dash_end(true); ?>
