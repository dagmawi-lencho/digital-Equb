<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null) && in_array((string) ($_POST['action'] ?? ''), ['admin_ceremony_seen', 'admin_ceremony_pay'], true)) {
    $drawId = (int) ($_POST['draw_id'] ?? 0);
    mark_admin_ceremony_seen($drawId);
    if (($_POST['action'] ?? '') === 'admin_ceremony_pay') {
        $equbId = (int) query_value('SELECT equb_id FROM equb_draws WHERE id = ?', [$drawId]);
        redirect($equbId ? 'equb.php?id=' . rawurlencode(equb_public_id($equbId)) . '#payout' : 'index.php');
    }
    redirect('index.php');
}

$stats = [
    t('Total Members') => (int) query_value('SELECT COUNT(*) FROM members WHERE deleted_at IS NULL'),
    t('Active Members') => (int) query_value("SELECT COUNT(*) FROM members WHERE status = 'active' AND deleted_at IS NULL"),
    t('Inactive Members') => (int) query_value("SELECT COUNT(*) FROM members WHERE status != 'active' AND deleted_at IS NULL"),
    t('VIP Members') => (int) query_value('SELECT COUNT(*) FROM members WHERE is_vip = 1 AND deleted_at IS NULL'),
    t('Total Equbs') => (int) query_value('SELECT COUNT(*) FROM equbs'),
    t('Active Equbs') => (int) query_value("SELECT COUNT(*) FROM equbs WHERE status = 'active'"),
    t('Upcoming Equbs') => (int) query_value("SELECT COUNT(*) FROM equbs WHERE status = 'upcoming'"),
    t('Completed Equbs') => (int) query_value("SELECT COUNT(*) FROM equbs WHERE status = 'completed'"),
    t('Canceled Equbs') => (int) query_value("SELECT COUNT(*) FROM equbs WHERE status = 'canceled'"),
    t('Total Transactions') => (int) query_value('SELECT COUNT(*) FROM transactions'),
    t('Total Money Collected') => money_format_minor((int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type = 'contribution' AND status = 'successful'")),
    t('Total Money Paid Out') => money_format_minor((int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type = 'payout' AND status = 'successful'")),
    t('Platform Revenue') => money_format_minor((int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type = 'fee' AND status = 'successful'")),
    t('Pending Payments') => (int) query_value("SELECT COUNT(*) FROM transactions WHERE status IN ('pending','processing')"),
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
$unpaidDraws = equb_unpaid_draws();
$ceremonyDraw = admin_ceremony_draw();
$dueDraws = [];
foreach (db()->query("SELECT * FROM equbs WHERE status = 'active'") as $equbRow) {
    $drawCount = count(equb_draws_for((int) $equbRow['id']));
    if (equb_payout_draw_open($equbRow, $drawCount) && equb_draw_candidates((int) $equbRow['id'])) {
        $dueDraws[] = $equbRow;
    }
}

function chart_labels(array $rows, string $key = 'month'): array
{
    return array_map(fn($row) => $row[$key], $rows);
}

dash_start(t('Overview'), 'admin', 'index.php');
?>
<?php if ($ceremonyDraw): ?>
    <?= admin_payout_ceremony_html($ceremonyDraw) ?>
<?php endif; ?>
<div class="page-head">
    <div>
        <h1><?= th('Super Admin Overview') ?></h1>
        <p class="muted"><?= th('Live platform totals from the Digital Equb database.') ?></p>
    </div>
</div>
<?php if ($dueDraws || $unpaidDraws): ?>
<section class="panel">
    <h2><?= th('Urgent Equb actions') ?></h2>
    <?php foreach ($dueDraws as $dueEqub): ?>
        <div class="list-row">
            <div>
                <strong><?= h($dueEqub['name']) ?></strong>
                <span class="muted"><?= th('Draw time reached. The spinner starts automatically.') ?></span>
            </div>
            <a class="btn" href="equb.php?id=<?= h(equb_public_id($dueEqub)) ?>"><?= th('Open draw') ?></a>
        </div>
    <?php endforeach; ?>
    <?php foreach ($unpaidDraws as $unpaid): ?>
        <div class="list-row">
            <div>
                <strong><?= h($unpaid['full_name']) ?></strong>
                <span class="muted"><?= h(t('{name} was drawn for {equb}. Pay this winner urgently.', ['name' => $unpaid['full_name'], 'equb' => $unpaid['equb_name']])) ?></span>
            </div>
            <a class="btn" href="equb.php?id=<?= h(equb_public_id((int) $unpaid['equb_id'])) ?>"><?= th('Pay now') ?></a>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<div class="quick-actions">
    <a class="btn" href="equb-create.php"><?= th('Create New Equb') ?></a>
    <a class="btn secondary" href="member-add.php"><?= th('Add New Member') ?></a>
    <a class="btn secondary" href="transactions.php"><?= th('View Transactions') ?></a>
    <a class="btn secondary" href="accounts.php?kind=paying"><?= th('Manage Accounts') ?></a>
    <a class="btn secondary" href="reports.php"><?= th('View Reports') ?></a>
</div>
<div class="stat-grid">
    <?php foreach ($stats as $label => $value): ?>
        <article class="stat-card"><span><?= h($label) ?></span><strong><?= h((string) $value) ?></strong></article>
    <?php endforeach; ?>
</div>
<div class="grid-2">
    <section class="panel"><h2><?= th('Member registration growth') ?></h2><div class="chart-box"><canvas id="memberChart"></canvas></div></section>
    <section class="panel"><h2><?= th('Equb status distribution') ?></h2><div class="chart-box"><canvas id="statusChart"></canvas></div></section>
</div>
<div class="grid-2">
    <section class="panel"><h2><?= th('Equb creation trends') ?></h2><div class="chart-box"><canvas id="equbChart"></canvas></div></section>
    <section class="panel"><h2><?= th('Monthly transaction volume') ?></h2><div class="chart-box"><canvas id="txnChart"></canvas></div></section>
</div>
<section class="panel"><h2><?= th('Payment collection vs payout') ?></h2><div class="chart-box"><canvas id="flowChart"></canvas></div></section>
<div class="grid-2">
    <section class="panel">
        <h2><?= th('Recent member registrations') ?></h2>
        <?php if (!$recentMembers): ?><p class="empty"><?= th('No members yet.') ?></p><?php endif; ?>
        <?php foreach ($recentMembers as $member): ?>
            <div class="list-row"><div><strong><?= h($member['full_name']) ?></strong><span class="muted"><?= h($member['created_at']) ?></span></div><a class="btn secondary btn-sm" href="member.php?id=<?= h(member_public_id($member)) ?>"><?= th('View') ?></a></div>
        <?php endforeach; ?>
    </section>
    <section class="panel">
        <h2><?= th('Recent transactions') ?></h2>
        <?php if (!$recentTxns): ?><p class="empty"><?= th('No transactions yet.') ?></p><?php endif; ?>
        <?php foreach ($recentTxns as $txn): ?>
            <div class="list-row"><div><strong><?= h($txn['txn_code']) ?></strong><span class="muted"><?= h(money_format_minor((int) $txn['amount'])) ?></span></div><a class="btn secondary btn-sm" href="transaction.php?id=<?= h(txn_public_id($txn)) ?>"><?= th('View') ?></a></div>
        <?php endforeach; ?>
    </section>
</div>
<div class="grid-2">
    <section class="panel">
        <h2><?= th('Recently created Equbs') ?></h2>
        <?php if (!$recentEqubs): ?><p class="empty"><?= th('No Equbs created yet.') ?></p><?php endif; ?>
        <?php foreach ($recentEqubs as $equb): ?>
            <div class="list-row"><div><strong><?= h($equb['name']) ?></strong><span class="badge <?= h($equb['status']) ?>"><?= h(t_status($equb['status'])) ?></span></div><a class="btn secondary btn-sm" href="equb.php?id=<?= h(equb_public_id($equb)) ?>"><?= th('View Details') ?></a></div>
        <?php endforeach; ?>
    </section>
    <section class="panel">
        <h2><?= th('Pending administrative activities') ?></h2>
        <?php if (!$pending): ?><p class="empty"><?= th('No pending payments.') ?></p><?php endif; ?>
        <?php foreach ($pending as $txn): ?>
            <div class="list-row"><div><strong><?= h($txn['txn_code']) ?></strong><span class="muted"><?= h($txn['full_name'] ?: t('Unassigned')) ?> · <?= h(t_status($txn['status'])) ?></span></div><a class="btn secondary btn-sm" href="transaction.php?id=<?= h(txn_public_id($txn)) ?>"><?= th('View') ?></a></div>
        <?php endforeach; ?>
    </section>
</div>
<script>
window.DASH_CHARTS = {
    memberChart: { type: 'line', data: { labels: <?= json_encode(chart_labels($memberGrowth)) ?>, datasets: [        { label: <?= json_encode(t('Members')) ?>, data: <?= json_encode(array_map('intval', array_column($memberGrowth, 'total'))) ?>, borderColor: '#0a4d3b', tension: 0.3 }] }, options: { maintainAspectRatio: false } },
    equbChart: { type: 'bar', data: { labels: <?= json_encode(chart_labels($equbGrowth)) ?>, datasets: [{ label: <?= json_encode(t('Equbs')) ?>, data: <?= json_encode(array_map('intval', array_column($equbGrowth, 'total'))) ?>, backgroundColor: '#0f6b52' }] }, options: { maintainAspectRatio: false } },
    txnChart: { type: 'bar', data: { labels: <?= json_encode(chart_labels($txnVolume)) ?>, datasets: [{ label: <?= json_encode(t('Volume')) ?>, data: <?= json_encode(array_map(fn($v) => ((int)$v)/100, array_column($txnVolume, 'total'))) ?>, backgroundColor: '#c9a227' }] }, options: { maintainAspectRatio: false } },
    flowChart: { type: 'line', data: { labels: <?= json_encode(chart_labels($collectVsPay)) ?>, datasets: [
        { label: <?= json_encode(t('Collected')) ?>, data: <?= json_encode(array_map(fn($v) => ((int)$v)/100, array_column($collectVsPay, 'collected'))) ?>, borderColor: '#0a4d3b', tension: 0.3 },
        { label: <?= json_encode(t('Paid out')) ?>, data: <?= json_encode(array_map(fn($v) => ((int)$v)/100, array_column($collectVsPay, 'paid'))) ?>, borderColor: '#9b2c2c', tension: 0.3 }
    ] }, options: { maintainAspectRatio: false } },
    statusChart: { type: 'doughnut', data: { labels: <?= json_encode(array_map('t_status', array_column($equbStatus, 'status'))) ?>, datasets: [{ data: <?= json_encode(array_map('intval', array_column($equbStatus, 'total'))) ?>, backgroundColor: ['#0a4d3b','#c9a227','#274690','#9b2c2c','#5b6f66'] }] }, options: { maintainAspectRatio: false } }
};
</script>
<?php dash_end(true); ?>
