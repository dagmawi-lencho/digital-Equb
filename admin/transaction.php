<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT t.*, m.full_name, e.name AS equb_name FROM transactions t LEFT JOIN members m ON m.id = t.member_id LEFT JOIN equbs e ON e.id = t.equb_id WHERE t.id = ?');
$stmt->execute([$id]);
$txn = $stmt->fetch();
if (!$txn) {
    flash_set('error', 'Transaction not found.');
    redirect('transactions.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    try {
        transition_transaction($id, (string) ($_POST['status'] ?? ''), trim((string) ($_POST['reason'] ?? '')));
        flash_set('success', 'Transaction status updated through the audit workflow.');
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
    }
    redirect('transaction.php?id=' . $id);
}

dash_start($txn['txn_code'], 'admin', 'transaction.php');
?>
<div class="page-head"><div><h1><?= h($txn['txn_code']) ?></h1><p class="muted">Traceable financial record</p></div></div>
<section class="detail-card">
    <dl class="dl-grid">
        <div><dt>Member</dt><dd><?= h($txn['full_name'] ?: '—') ?></dd></div>
        <div><dt>Equb</dt><dd><?= h($txn['equb_name'] ?: '—') ?></dd></div>
        <div><dt>Type</dt><dd><?= h($txn['type']) ?></dd></div>
        <div><dt>Amount</dt><dd><?= h(money_format_minor((int) $txn['amount'])) ?></dd></div>
        <div><dt>Payment method</dt><dd><?= h($txn['payment_method'] ?: '—') ?></dd></div>
        <div><dt>Provider reference</dt><dd><?= h($txn['reference_no'] ?: '—') ?></dd></div>
        <div><dt>Status</dt><dd><span class="badge <?= h($txn['status']) ?>"><?= h($txn['status']) ?></span></dd></div>
        <div><dt>Date</dt><dd><?= h($txn['created_at']) ?></dd></div>
        <div><dt>Notes</dt><dd><?= h($txn['notes'] ?: '—') ?></dd></div>
        <div><dt>Related transaction</dt><dd><?= $txn['related_txn_id'] ? (int) $txn['related_txn_id'] : '—' ?></dd></div>
    </dl>
</section>
<?php if ($txn['status'] !== 'reversed' && $txn['status'] !== 'refunded'): ?>
<section class="form-card">
    <h2>Auditable status action</h2>
    <p class="muted">Successful transactions can only be reversed or refunded. They cannot be edited into another ordinary status.</p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <div class="form-grid">
            <div class="field"><label>Next status</label>
                <select name="status">
                    <?php if ($txn['status'] === 'pending'): ?><option value="processing">Processing</option><option value="successful">Successful</option><option value="failed">Failed</option><?php endif; ?>
                    <?php if ($txn['status'] === 'processing'): ?><option value="successful">Successful</option><option value="failed">Failed</option><?php endif; ?>
                    <?php if ($txn['status'] === 'failed'): ?><option value="pending">Pending</option><?php endif; ?>
                    <?php if ($txn['status'] === 'successful'): ?><option value="reversed">Reversed</option><option value="refunded">Refunded</option><?php endif; ?>
                </select>
            </div>
            <div class="field"><label>Reason</label><input name="reason" required></div>
        </div>
        <p><button class="btn" type="submit" data-confirm="Apply this audited status change?">Update status</button></p>
    </form>
</section>
<?php endif; ?>
<?php dash_end(); ?>
