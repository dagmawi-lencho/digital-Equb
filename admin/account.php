<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM accounts WHERE id = ?');
$stmt->execute([$id]);
$account = $stmt->fetch();
if (!$account) {
    flash_set('error', t('Account not found.'));
    redirect('accounts.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'update') {
        $name = trim((string) ($_POST['account_name'] ?? ''));
        if ($name === '') {
            flash_set('error', t('Account name is required.'));
            redirect('account.php?id=' . $id . '#edit');
        }
        $institution = trim((string) ($_POST['institution'] ?? ''));
        $provider = trim((string) ($_POST['provider'] ?? ''));
        if ($account['kind'] === 'paying') {
            $method = normalize_payment_method((string) ($_POST['payment_method'] ?? ''));
            if ($method === '') {
                flash_set('error', t('Choose Telebirr or CBE.'));
                redirect('account.php?id=' . $id . '#edit');
            }
            $institution = $method === 'cbe' ? 'CBE' : 'Telebirr';
            $provider = $institution;
        }
        db()->prepare('UPDATE accounts SET account_name = ?, institution = ?, holder_name = ?, provider = ? WHERE id = ?')
            ->execute([
                $name,
                $institution,
                trim((string) ($_POST['holder_name'] ?? '')),
                $provider,
                $id,
            ]);
        $accountNumber = trim((string) ($_POST['account_number'] ?? ''));
        if ($accountNumber !== '') {
            db()->prepare('UPDATE accounts SET account_number = ? WHERE id = ?')->execute([$accountNumber, $id]);
        }
        audit_log('account_updated', 'account', $id, 'Account details updated');
        flash_set('success', t('Account updated.'));
    } elseif ($action === 'toggle') {
        $status = $account['status'] === 'active' ? 'inactive' : 'active';
        db()->prepare('UPDATE accounts SET status = ? WHERE id = ?')->execute([$status, $id]);
        audit_log('account_status', 'account', $id, $status);
        flash_set('success', t('Account status updated.'));
    } elseif ($action === 'default') {
        db()->prepare('UPDATE accounts SET is_default = 0 WHERE kind = ?')->execute([$account['kind']]);
        db()->prepare('UPDATE accounts SET is_default = 1 WHERE id = ?')->execute([$id]);
        audit_log('account_default', 'account', $id, 'Set as default');
        flash_set('success', t('Default account updated.'));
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
<div class="page-head">
    <div><h1><?= h($account['account_name']) ?></h1><p class="muted"><?= h(t($account['kind'] === 'payout' ? 'Payout account' : 'Paying account')) ?></p></div>
    <a class="btn secondary" href="accounts.php?kind=<?= h($account['kind'] === 'payout' ? 'payout' : 'paying') ?>"><?= th('Back to accounts') ?></a>
</div>
<section class="detail-card">
    <dl class="dl-grid">
        <?php if ($account['kind'] === 'paying'): ?>
            <div><dt><?= th('Payment method') ?></dt><dd><?= h(paying_account_method_label($account)) ?></dd></div>
        <?php else: ?>
            <div><dt><?= th('Institution') ?></dt><dd><?= h($account['institution'] ?: '—') ?></dd></div>
        <?php endif; ?>
        <div><dt><?= th('Account / Merchant ID') ?></dt><dd><?= h(mask_account($account['account_number'])) ?></dd></div>
        <div><dt><?= th('Holder') ?></dt><dd><?= h($account['holder_name'] ?: '—') ?></dd></div>
        <?php if ($account['kind'] !== 'paying'): ?>
            <div><dt><?= th('Provider') ?></dt><dd><?= h($account['provider'] ?: '—') ?></dd></div>
        <?php endif; ?>
        <div><dt><?= th('Integration') ?></dt><dd><?= h($account['integration_status'] === 'not_connected' ? t('Not connected') : t((string) $account['integration_status'])) ?></dd></div>
        <div><dt><?= th('Status') ?></dt><dd><?= h(t_status($account['status'])) ?></dd></div>
        <div><dt><?= th('Created') ?></dt><dd><?= h($account['created_at']) ?></dd></div>
        <div><dt><?= th('Reconciliation') ?></dt><dd><?= count($failed) ? h(t('{count} failed records need review', ['count' => count($failed)])) : th('No failed records in recent history') ?></dd></div>
    </dl>
</section>
<section class="form-card" id="edit">
    <h2><?= th('Edit account') ?></h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <div class="form-grid">
            <div class="field"><label><?= th('Account Name') ?></label><input name="account_name" value="<?= h($account['account_name']) ?>" required></div>
            <?php if ($account['kind'] === 'paying'): ?>
                <?php $selectedMethod = paying_account_method($account); ?>
                <div class="field">
                    <label><?= th('Payment method') ?></label>
                    <select name="payment_method" required>
                        <option value=""><?= th('Choose Telebirr or CBE') ?></option>
                        <option value="telebirr" <?= $selectedMethod === 'telebirr' ? 'selected' : '' ?>>Telebirr</option>
                        <option value="cbe" <?= $selectedMethod === 'cbe' ? 'selected' : '' ?>>CBE</option>
                    </select>
                </div>
                <div class="field"><label><?= th('Account Number or Merchant ID') ?></label><input name="account_number" value="<?= h($account['account_number']) ?>"></div>
            <?php else: ?>
                <div class="field"><label><?= th('Institution') ?></label><input name="institution" value="<?= h($account['institution']) ?>"></div>
                <div class="field"><label><?= th('Replace account number') ?></label><input name="account_number" placeholder="<?= th('Leave blank to keep current') ?>"></div>
            <?php endif; ?>
            <div class="field"><label><?= th('Holder') ?></label><input name="holder_name" value="<?= h($account['holder_name']) ?>"></div>
            <?php if ($account['kind'] !== 'paying'): ?>
                <div class="field"><label><?= th('Provider') ?></label><input name="provider" value="<?= h($account['provider']) ?>"></div>
            <?php endif; ?>
        </div>
        <p><button class="btn" type="submit"><?= th('Save changes') ?></button></p>
    </form>
    <form method="post" class="quick-actions">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="toggle">
        <button class="btn secondary" type="submit"><?= $account['status'] === 'active' ? th('Deactivate') : th('Activate') ?></button>
    </form>
    <form method="post" class="quick-actions">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="default">
        <button class="btn secondary" type="submit"><?= th('Set as default') ?></button>
    </form>
</section>
<section class="panel">
    <h2><?= $account['kind'] === 'payout' ? th('Payout history') : th('Collection history') ?></h2>
    <?php if ($account['kind'] === 'payout'): ?><p class="muted"><?= h(t('Failed payouts: {count}. Actual provider payouts are not executed from this screen without a connected integration and confirmation.', ['count' => count($failed)])) ?></p><?php endif; ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th><?= th('ID') ?></th><th><?= th('Member') ?></th><th><?= th('Amount') ?></th><th><?= th('Status') ?></th><th><?= th('Date') ?></th></tr></thead>
            <tbody>
            <?php if (!$history): ?><tr><td colspan="5" class="empty"><?= th('No history yet.') ?></td></tr><?php endif; ?>
            <?php foreach ($history as $txn): ?>
                <tr>
                    <td><a class="btn secondary btn-sm" href="transaction.php?id=<?= h(txn_public_id($txn)) ?>"><?= h($txn['txn_code']) ?></a></td>
                    <td><?= h($txn['full_name'] ?: '—') ?></td>
                    <td><?= h(money_format_minor((int) $txn['amount'])) ?></td>
                    <td><?= h(t_status($txn['status'])) ?></td>
                    <td><?= h($txn['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php dash_end(); ?>
