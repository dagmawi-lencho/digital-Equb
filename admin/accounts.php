<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$kind = ($_GET['kind'] ?? 'paying') === 'payout' ? 'payout' : 'paying';
$title = $kind === 'payout' ? t('Payout Accounts') : t('Paying Accounts');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? 'create');
    if ($action === 'create') {
        $name = trim((string) ($_POST['account_name'] ?? ''));
        $method = $kind === 'paying' ? normalize_payment_method((string) ($_POST['payment_method'] ?? '')) : '';
        if ($name === '') {
            flash_set('error', t('Account name is required.'));
        } elseif ($kind === 'paying' && $method === '') {
            flash_set('error', t('Choose Telebirr or CBE.'));
        } else {
            $institution = $kind === 'paying' ? ($method === 'cbe' ? 'CBE' : 'Telebirr') : trim((string) ($_POST['institution'] ?? ''));
            $provider = $kind === 'paying' ? $institution : trim((string) ($_POST['provider'] ?? ''));
            db()->prepare('INSERT INTO accounts (kind, account_name, institution, account_number, holder_name, provider, integration_status, status, is_default, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([
                    $kind,
                    $name,
                    $institution,
                    trim((string) ($_POST['account_number'] ?? '')),
                    trim((string) ($_POST['holder_name'] ?? '')),
                    $provider,
                    'not_connected',
                    'active',
                    0,
                    date('c'),
                ]);
            $id = (int) db()->lastInsertId();
            audit_log('account_created', 'account', $id, $kind);
            flash_set('success', t('Account added.'));
        }
    }
    redirect('accounts.php?kind=' . $kind);
}

$accounts = db()->prepare('SELECT * FROM accounts WHERE kind = ? ORDER BY is_default DESC, id DESC');
$accounts->execute([$kind]);
$accounts = $accounts->fetchAll();

dash_start($title, 'admin', 'accounts.php');
?>
<div class="page-head"><div><h1><?= h($title) ?></h1><p class="muted"><?= $kind === 'paying' ? th('Telebirr and CBE receiving accounts are shown to members after they choose a payment method.') : th('Account numbers are masked in lists. Full credentials are never shown after save.') ?></p></div></div>
<section class="form-card">
    <h2><?= $kind === 'payout' ? th('Add Payout Account') : th('Add Paying Account') ?></h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="create">
        <div class="form-grid">
            <div class="field"><label><?= th('Account Name') ?></label><input name="account_name" required></div>
            <?php if ($kind === 'paying'): ?>
                <div class="field">
                    <label><?= th('Payment method') ?></label>
                    <select name="payment_method" required>
                        <option value=""><?= th('Choose Telebirr or CBE') ?></option>
                        <option value="telebirr">Telebirr</option>
                        <option value="cbe">CBE</option>
                    </select>
                </div>
            <?php else: ?>
                <div class="field"><label><?= th('Financial Institution') ?></label><input name="institution" placeholder="CBE, Telebirr"></div>
            <?php endif; ?>
            <div class="field"><label><?= th('Account Number or Merchant ID') ?></label><input name="account_number"></div>
            <div class="field"><label><?= th('Account Holder') ?></label><input name="holder_name"></div>
            <?php if ($kind === 'payout'): ?>
                <div class="field"><label><?= th('Payment Provider') ?></label><input name="provider" placeholder="Telebirr, CBE Birr"></div>
            <?php endif; ?>
        </div>
        <p><button class="btn" type="submit"><?= th('Save account') ?></button></p>
    </form>
</section>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th><?= th('Name') ?></th>
                <th><?= $kind === 'paying' ? th('Payment method') : th('Institution') ?></th>
                <th><?= th('Account') ?></th>
                <th><?= th('Holder') ?></th>
                <?php if ($kind === 'payout'): ?><th><?= th('Provider') ?></th><?php endif; ?>
                <th><?= th('Integration') ?></th>
                <th><?= th('Status') ?></th>
                <th><?= th('Default') ?></th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$accounts): ?><tr><td colspan="<?= $kind === 'paying' ? 8 : 9 ?>" class="empty"><?= th('No accounts configured.') ?></td></tr><?php endif; ?>
        <?php foreach ($accounts as $account): ?>
            <tr>
                <td><?= h($account['account_name']) ?></td>
                <td><?= h($kind === 'paying' ? paying_account_method_label($account) : ($account['institution'] ?: '—')) ?></td>
                <td><?= h(mask_account($account['account_number'])) ?></td>
                <td><?= h($account['holder_name'] ?: '—') ?></td>
                <?php if ($kind === 'payout'): ?><td><?= h($account['provider'] ?: '—') ?></td><?php endif; ?>
                <td><?= h(t($account['integration_status'] === 'not_connected' ? 'Not connected' : (string) $account['integration_status'])) ?></td>
                <td><span class="badge <?= h($account['status']) ?>"><?= h(t_status($account['status'])) ?></span></td>
                <td><?= !empty($account['is_default']) ? th('Yes') : th('No') ?></td>
                <td>
                    <div class="table-actions">
                        <a class="btn secondary btn-sm" href="account.php?id=<?= (int) $account['id'] ?>"><?= th('View') ?></a>
                        <a class="btn btn-sm" href="account.php?id=<?= (int) $account['id'] ?>#edit"><?= th('Edit') ?></a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php dash_end(); ?>
