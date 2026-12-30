<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$member = require_member();
$id = resolve_txn_id($_GET['id'] ?? '');
$stmt = db()->prepare('SELECT t.*, e.name AS equb_name FROM transactions t LEFT JOIN equbs e ON e.id = t.equb_id WHERE t.id = ? AND t.member_id = ?');
$stmt->execute([$id, (int) $member['id']]);
$txn = $stmt->fetch();
if (!$txn) {
    flash_set('error', t('Transaction not found.'));
    redirect('transactions.php');
}

dash_start($txn['txn_code'], 'user', 'transaction.php');
?>
<div class="page-head"><div><h1><?= h($txn['txn_code']) ?></h1><p class="muted"><?= th('Receipt for your transaction') ?></p></div></div>
<section class="detail-card">
    <dl class="dl-grid">
        <div><dt><?= th('Equb') ?></dt><dd><?= h($txn['equb_name'] ?: '—') ?></dd></div>
        <div><dt><?= th('Type') ?></dt><dd><?= h(t_status($txn['type'])) ?></dd></div>
        <div><dt><?= th('Amount') ?></dt><dd><?= h(money_format_minor((int) $txn['amount'])) ?></dd></div>
        <div><dt><?= th('Payment method') ?></dt><dd><?= h($txn['payment_method'] ?: '—') ?></dd></div>
        <div><dt><?= th('Reference') ?></dt><dd><?= h($txn['reference_no'] ?: '—') ?></dd></div>
        <div><dt><?= th('Status') ?></dt><dd><?= h(t_status($txn['status'])) ?></dd></div>
        <div><dt><?= th('Date') ?></dt><dd><?= h(ui_date($txn['created_at'])) ?></dd></div>
    </dl>
    <p class="hero-actions">
        <a class="btn secondary" href="transactions.php"><?= th('Back to transactions') ?></a>
        <button class="btn" type="button" onclick="window.print()"><?= th('Download / print receipt') ?></button>
    </p>
</section>
<?php dash_end(); ?>
