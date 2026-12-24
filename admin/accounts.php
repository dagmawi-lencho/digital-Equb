<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$kind = ($_GET['kind'] ?? 'paying') === 'payout' ? 'payout' : 'paying';
$title = $kind === 'payout' ? 'Payout Accounts' : 'Paying Accounts';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? 'create');
    if ($action === 'create') {
        $name = trim((string) ($_POST['account_name'] ?? ''));
        if ($name === '') {
            flash_set('error', 'Account name is required.');
        } else {
            db()->prepare('INSERT INTO accounts (kind, account_name, institution, account_number, holder_name, provider, integration_status, status, is_default, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([
                    $kind,
                    $name,
                    trim((string) ($_POST['institution'] ?? '')),
                    trim((string) ($_POST['account_number'] ?? '')),
                    trim((string) ($_POST['holder_name'] ?? '')),
                    trim((string) ($_POST['provider'] ?? '')),
                    'not_connected',
                    'active',
                    0,
                    date('c'),
                ]);
            $id = (int) db()->lastInsertId();
            audit_log('account_created', 'account', $id, $kind);
            flash_set('success', 'Account added.');
        }
    }
    redirect('accounts.php?kind=' . $kind);
}

$accounts = db()->prepare('SELECT * FROM accounts WHERE kind = ? ORDER BY is_default DESC, id DESC');
$accounts->execute([$kind]);
$accounts = $accounts->fetchAll();

dash_start($title, 'admin', 'accounts.php');
?>
<div class="page-head"><div><h1><?= h($title) ?></h1><p class="muted"><?= $kind === 'paying' ? 'Telebirr and CBE receiving accounts are shown to members after they choose a payment method.' : 'Account numbers are masked in lists. Full credentials are never shown after save.' ?></p></div></div>
<section class="form-card">
    <h2>Add <?= $kind === 'payout' ? 'Payout' : 'Paying' ?> Account</h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="field"><label>Account Name</label><input name="account_name" required></div>
            <div class="field"><label>Financial Institution</label><input name="institution" placeholder="CBE, Telebirr"></div>
            <div class="field"><label>Account Number or Merchant ID</label><input name="account_number"></div>
            <div class="field"><label>Account Holder</label><input name="holder_name"></div>
            <div class="field"><label>Payment Provider</label><input name="provider" placeholder="Telebirr, CBE Birr"></div>
        </div>
        <p><button class="btn" type="submit">Save account</button></p>
    </form>
</section>
<div class="table-wrap">
    <table>
        <thead><tr><th>Name</th><th>Institution</th><th>Account</th><th>Holder</th><th>Provider</th><th>Integration</th><th>Status</th><th>Default</th><th></th></tr></thead>
        <tbody>
        <?php if (!$accounts): ?><tr><td colspan="9" class="empty">No accounts configured.</td></tr><?php endif; ?>
        <?php foreach ($accounts as $account): ?>
            <tr>
                <td><?= h($account['account_name']) ?></td>
                <td><?= h($account['institution'] ?: '—') ?></td>
                <td><?= h(mask_account($account['account_number'])) ?></td>
                <td><?= h($account['holder_name'] ?: '—') ?></td>
                <td><?= h($account['provider'] ?: '—') ?></td>
                <td><?= h($account['integration_status']) ?></td>
                <td><span class="badge <?= h($account['status']) ?>"><?= h($account['status']) ?></span></td>
                <td><?= !empty($account['is_default']) ? 'Yes' : 'No' ?></td>
                <td><a href="account.php?id=<?= (int) $account['id'] ?>">View</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php dash_end(); ?>
