<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$id = resolve_txn_id($_GET['id'] ?? '');
$stmt = db()->prepare('SELECT t.*, m.full_name, e.name AS equb_name FROM transactions t LEFT JOIN members m ON m.id = t.member_id LEFT JOIN equbs e ON e.id = t.equb_id WHERE t.id = ?');
$stmt->execute([$id]);
$txn = $stmt->fetch();
if (!$txn) {
    flash_set('error', t('Transaction not found.'));
    redirect('transactions.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    try {
        transition_transaction($id, (string) ($_POST['status'] ?? ''), trim((string) ($_POST['reason'] ?? '')));
        flash_set('success', t('Transaction status updated through the audit workflow.'));
    } catch (Throwable $e) {
        flash_set('error', t($e->getMessage()));
    }
    redirect('transaction.php?id=' . rawurlencode(txn_public_id($txn)));
}

dash_start($txn['txn_code'], 'admin', 'transaction.php');
?>
<div class="page-head"><div><h1><?= h($txn['txn_code']) ?></h1><p class="muted"><?= th('Traceable financial record') ?></p></div></div>
<section class="detail-card">
    <dl class="dl-grid">
        <div><dt><?= th('Member') ?></dt><dd><?= h($txn['full_name'] ?: '—') ?></dd></div>
        <div><dt><?= th('Equb') ?></dt><dd><?= h($txn['equb_name'] ?: '—') ?></dd></div>
        <div><dt><?= th('Type') ?></dt><dd><?= h(t_status($txn['type'])) ?></dd></div>
        <div><dt><?= th('Amount') ?></dt><dd><?= h(money_format_minor((int) $txn['amount'])) ?></dd></div>
        <div><dt><?= th('Payment method') ?></dt><dd><?= h($txn['payment_method'] ?: '—') ?></dd></div>
        <div><dt><?= th('Provider reference') ?></dt><dd><?= h($txn['reference_no'] ?: '—') ?></dd></div>
        <div><dt><?= th('Status') ?></dt><dd><span class="badge <?= h($txn['status']) ?>"><?= h(t_status($txn['status'])) ?></span></dd></div>
        <div><dt><?= th('Date') ?></dt><dd><?= h($txn['created_at']) ?></dd></div>
        <div><dt><?= th('Notes') ?></dt><dd><?= h($txn['notes'] ?: '—') ?></dd></div>
        <div><dt><?= th('Related transaction') ?></dt><dd><?= $txn['related_txn_id'] ? (int) $txn['related_txn_id'] : '—' ?></dd></div>
    </dl>
</section>
<?php if ($txn['status'] !== 'reversed' && $txn['status'] !== 'refunded'): ?>
<section class="form-card">
    <h2><?= th('Auditable status action') ?></h2>
    <p class="muted"><?= th('Successful transactions can only be reversed or refunded. They cannot be edited into another ordinary status.') ?></p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <div class="form-grid">
            <div class="field"><label><?= th('Next status') ?></label>
                <select name="status">
                    <?php if ($txn['status'] === 'pending'): ?><option value="processing"><?= th('Processing') ?></option><option value="successful"><?= th('Successful') ?></option><option value="failed"><?= th('Failed') ?></option><?php endif; ?>
                    <?php if ($txn['status'] === 'processing'): ?><option value="successful"><?= th('Successful') ?></option><option value="failed"><?= th('Failed') ?></option><?php endif; ?>
                    <?php if ($txn['status'] === 'failed'): ?><option value="pending"><?= th('Pending') ?></option><?php endif; ?>
                    <?php if ($txn['status'] === 'successful'): ?><option value="reversed"><?= th('Reversed') ?></option><option value="refunded"><?= th('Refunded') ?></option><?php endif; ?>
                </select>
            </div>
            <div class="field"><label><?= th('Reason') ?></label><input name="reason" required></div>
        </div>
        <p><button class="btn" type="submit" data-confirm="<?= th('Apply this audited status change?') ?>"><?= th('Update status') ?></button></p>
    </form>
</section>
<?php endif; ?>
<?php dash_end(); ?>
