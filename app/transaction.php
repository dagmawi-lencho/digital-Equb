<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$member = require_member();
$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT t.*, e.name AS equb_name FROM transactions t LEFT JOIN equbs e ON e.id = t.equb_id WHERE t.id = ? AND t.member_id = ?');
$stmt->execute([$id, (int) $member['id']]);
$txn = $stmt->fetch();
if (!$txn) {
    flash_set('error', 'Transaction not found.');
    redirect('transactions.php');
}

dash_start($txn['txn_code'], 'user', 'transaction.php');
?>
<div class="page-head"><div><h1><?= h($txn['txn_code']) ?></h1><p class="muted">Receipt for your transaction</p></div></div>
<section class="detail-card">
    <dl class="dl-grid">
        <div><dt>Equb</dt><dd><?= h($txn['equb_name'] ?: '—') ?></dd></div>
        <div><dt>Type</dt><dd><?= h($txn['type']) ?></dd></div>
        <div><dt>Amount</dt><dd><?= h(money_format_minor((int) $txn['amount'])) ?></dd></div>
        <div><dt>Payment method</dt><dd><?= h($txn['payment_method'] ?: '—') ?></dd></div>
        <div><dt>Reference</dt><dd><?= h($txn['reference_no'] ?: '—') ?></dd></div>
        <div><dt>Status</dt><dd><?= h($txn['status']) ?></dd></div>
        <div><dt>Date</dt><dd><?= h(ui_date($txn['created_at'])) ?></dd></div>
    </dl>
    <p class="hero-actions">
        <a class="btn secondary" href="transactions.php">Back to transactions</a>
        <button class="btn" type="button" onclick="window.print()">Download / print receipt</button>
    </p>
</section>
<?php dash_end(); ?>
