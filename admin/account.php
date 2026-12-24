<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM accounts WHERE id = ?');
$stmt->execute([$id]);
$account = $stmt->fetch();
if (!$account) {
    flash_set('error', 'Account not found.');
    redirect('accounts.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'update') {
        db()->prepare('UPDATE accounts SET account_name = ?, institution = ?, holder_name = ?, provider = ? WHERE id = ?')
            ->execute([
                trim((string) ($_POST['account_name'] ?? '')),
                trim((string) ($_POST['institution'] ?? '')),
                trim((string) ($_POST['holder_name'] ?? '')),
                trim((string) ($_POST['provider'] ?? '')),
                $id,
            ]);
        if (trim((string) ($_POST['account_number'] ?? '')) !== '') {
            db()->prepare('UPDATE accounts SET account_number = ? WHERE id = ?')->execute([trim((string) $_POST['account_number']), $id]);
        }
        audit_log('account_updated', 'account', $id, 'Account details updated');
        flash_set('success', 'Account updated.');
    } elseif ($action === 'toggle') {
        $status = $account['status'] === 'active' ? 'inactive' : 'active';
        db()->prepare('UPDATE accounts SET status = ? WHERE id = ?')->execute([$status, $id]);
        audit_log('account_status', 'account', $id, $status);
        flash_set('success', 'Account status updated.');
    } elseif ($action === 'default') {
        db()->prepare('UPDATE accounts SET is_default = 0 WHERE kind = ?')->execute([$account['kind']]);
        db()->prepare('UPDATE accounts SET is_default = 1 WHERE id = ?')->execute([$id]);
        audit_log('account_default', 'account', $id, 'Set as default');
        flash_set('success', 'Default account updated.');
    }
    redirect('account.php?id=' . $id);
}

$type = $account['kind'] === 'payout' ? 'payout' : 'contribution';
$history = db()->prepare('SELECT t.*, m.full_name FROM transactions t LEFT JOIN members m ON m.id = t.member_id WHERE t.type = ? ORDER BY t.id DESC LIMIT 30');
$history->execute([$type]);
$history = $history->fetchAll();
$failed = array_filter($history, fn($row) => $row['status'] === 'failed');

dash_start($account['account_name'], 'admin', 'account.php');
?>
<div class="page-head"><div><h1><?= h($account['account_name']) ?></h1><p class="muted"><?= h(ucfirst($account['kind'])) ?> account</p></div></div>
<section class="detail-card">
    <dl class="dl-grid">
        <div><dt>Institution</dt><dd><?= h($account['institution'] ?: '—') ?></dd></div>
        <div><dt>Account / Merchant ID</dt><dd><?= h(mask_account($account['account_number'])) ?></dd></div>
        <div><dt>Holder</dt><dd><?= h($account['holder_name'] ?: '—') ?></dd></div>
        <div><dt>Provider</dt><dd><?= h($account['provider'] ?: '—') ?></dd></div>
        <div><dt>Integration</dt><dd><?= h($account['integration_status'] === 'not_connected' ? 'Not connected' : $account['integration_status']) ?></dd></div>
        <div><dt>Status</dt><dd><?= h($account['status']) ?></dd></div>
        <div><dt>Created</dt><dd><?= h($account['created_at']) ?></dd></div>
        <div><dt>Reconciliation</dt><dd><?= count($failed) ? count($failed) . ' failed records need review' : 'No failed records in recent history' ?></dd></div>
    </dl>
</section>
<section class="form-card">
    <h2>Edit account</h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <div class="form-grid">
            <div class="field"><label>Account Name</label><input name="account_name" value="<?= h($account['account_name']) ?>" required></div>
            <div class="field"><label>Institution</label><input name="institution" value="<?= h($account['institution']) ?>"></div>
            <div class="field"><label>Replace account number</label><input name="account_number" placeholder="Leave blank to keep current"></div>
            <div class="field"><label>Holder</label><input name="holder_name" value="<?= h($account['holder_name']) ?>"></div>
            <div class="field"><label>Provider</label><input name="provider" value="<?= h($account['provider']) ?>"></div>
        </div>
        <p><button class="btn" type="submit">Save</button></p>
    </form>
    <form method="post" class="quick-actions">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="toggle">
        <button class="btn secondary" type="submit"><?= $account['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
    </form>
    <form method="post" class="quick-actions">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="default">
        <button class="btn secondary" type="submit">Set as default</button>
    </form>
</section>
<section class="panel">
    <h2><?= $account['kind'] === 'payout' ? 'Payout history' : 'Collection history' ?></h2>
    <?php if ($account['kind'] === 'payout'): ?><p class="muted">Failed payouts: <?= count($failed) ?>. Actual provider payouts are not executed from this screen without a connected integration and confirmation.</p><?php endif; ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Member</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php if (!$history): ?><tr><td colspan="5" class="empty">No history yet.</td></tr><?php endif; ?>
            <?php foreach ($history as $txn): ?>
                <tr>
                    <td><a href="transaction.php?id=<?= (int) $txn['id'] ?>"><?= h($txn['txn_code']) ?></a></td>
                    <td><?= h($txn['full_name'] ?: '—') ?></td>
                    <td><?= h(money_format_minor((int) $txn['amount'])) ?></td>
                    <td><?= h($txn['status']) ?></td>
                    <td><?= h($txn['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php dash_end(); ?>
