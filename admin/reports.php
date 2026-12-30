<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$collected = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type = 'contribution' AND status = 'successful'");
$paid = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type = 'payout' AND status = 'successful'");
$refunded = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type = 'refund' AND status = 'successful'");
$fees = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE type = 'fee' AND status = 'successful'");
$pending = (int) query_value("SELECT COUNT(*) FROM transactions WHERE status IN ('pending','processing')");
$failed = (int) query_value("SELECT COUNT(*) FROM transactions WHERE status = 'failed'");

dash_start(t('Reports'), 'admin', 'reports.php');
?>
<div class="page-head">
    <div><h1><?= th('Reports') ?></h1><p class="muted"><?= th('Financial totals are calculated on the server from stored transactions.') ?></p></div>
    <a class="btn secondary" href="export.php?type=transactions"><?= th('Export transactions') ?></a>
</div>
<div class="stat-grid">
    <article class="stat-card"><span><?= th('Collected') ?></span><strong><?= h(money_format_minor($collected)) ?></strong></article>
    <article class="stat-card"><span><?= th('Paid out') ?></span><strong><?= h(money_format_minor($paid)) ?></strong></article>
    <article class="stat-card"><span><?= th('Refunded') ?></span><strong><?= h(money_format_minor($refunded)) ?></strong></article>
    <article class="stat-card"><span><?= th('Fees') ?></span><strong><?= h(money_format_minor($fees)) ?></strong></article>
    <article class="stat-card"><span><?= th('Pending') ?></span><strong><?= $pending ?></strong></article>
    <article class="stat-card"><span><?= th('Failed') ?></span><strong><?= $failed ?></strong></article>
    <article class="stat-card"><span><?= th('Net retained') ?></span><strong><?= h(money_format_minor($collected - $paid - $refunded)) ?></strong></article>
</div>
<p class="muted"><?= th('Reconciliation compares successful collections, payouts, refunds, and failed records. Provider settlement files can be added when payment APIs are connected.') ?></p>
<?php dash_end(); ?>
