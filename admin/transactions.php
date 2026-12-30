<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'from' => trim((string) ($_GET['from'] ?? '')),
    'to' => trim((string) ($_GET['to'] ?? '')),
    'member_id' => (int) ($_GET['member_id'] ?? 0),
    'equb_id' => (int) ($_GET['equb_id'] ?? 0),
    'type' => trim((string) ($_GET['type'] ?? '')),
    'method' => trim((string) ($_GET['method'] ?? '')),
    'status' => trim((string) ($_GET['status'] ?? '')),
];
$page = (int) ($_GET['page'] ?? 1);
$where = ['1=1'];
$params = [];
if ($filters['q'] !== '') {
    $where[] = '(t.txn_code LIKE ? OR t.reference_no LIKE ? OR m.full_name LIKE ?)';
    $like = '%' . $filters['q'] . '%';
    array_push($params, $like, $like, $like);
}
if ($filters['from'] !== '') { $where[] = 'date(t.created_at) >= date(?)'; $params[] = $filters['from']; }
if ($filters['to'] !== '') { $where[] = 'date(t.created_at) <= date(?)'; $params[] = $filters['to']; }
if ($filters['member_id']) { $where[] = 't.member_id = ?'; $params[] = $filters['member_id']; }
if ($filters['equb_id']) { $where[] = 't.equb_id = ?'; $params[] = $filters['equb_id']; }
if ($filters['type'] !== '') { $where[] = 't.type = ?'; $params[] = $filters['type']; }
if ($filters['method'] !== '') { $where[] = 't.payment_method = ?'; $params[] = $filters['method']; }
if ($filters['status'] !== '') { $where[] = 't.status = ?'; $params[] = $filters['status']; }
$sqlWhere = implode(' AND ', $where);
$total = (int) query_value("SELECT COUNT(*) FROM transactions t LEFT JOIN members m ON m.id = t.member_id WHERE $sqlWhere", $params);
$pager = paginate($total, $page, 20);
$stmt = db()->prepare("SELECT t.*, m.full_name, e.name AS equb_name FROM transactions t LEFT JOIN members m ON m.id = t.member_id LEFT JOIN equbs e ON e.id = t.equb_id WHERE $sqlWhere ORDER BY t.id DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();
$members = db()->query("SELECT id, full_name FROM members WHERE deleted_at IS NULL ORDER BY full_name")->fetchAll();
$equbs = db()->query('SELECT id, name FROM equbs ORDER BY name')->fetchAll();

dash_start(t('Transactions'), 'admin', 'transactions.php');
?>
<div class="page-head">
    <div><h1><?= th('Transaction Management') ?></h1><p class="muted"><?= th('Every financial record is stored and auditable. Successful transactions cannot be rewritten.') ?></p></div>
    <a class="btn secondary" href="export.php?type=transactions&<?= h(http_build_query($filters)) ?>"><?= th('Export report') ?></a>
</div>
<form method="get" class="filters">
    <input type="search" name="q" value="<?= h($filters['q']) ?>" placeholder="<?= th('Search ID, reference, member') ?>">
    <input type="date" name="from" value="<?= h($filters['from']) ?>">
    <input type="date" name="to" value="<?= h($filters['to']) ?>">
    <select name="member_id"><option value=""><?= th('All members') ?></option><?php foreach ($members as $m): ?><option value="<?= (int) $m['id'] ?>" <?= $filters['member_id'] === (int) $m['id'] ? 'selected' : '' ?>><?= h($m['full_name']) ?></option><?php endforeach; ?></select>
    <select name="equb_id"><option value=""><?= th('All Equbs') ?></option><?php foreach ($equbs as $e): ?><option value="<?= (int) $e['id'] ?>" <?= $filters['equb_id'] === (int) $e['id'] ? 'selected' : '' ?>><?= h($e['name']) ?></option><?php endforeach; ?></select>
    <select name="type"><option value=""><?= th('All types') ?></option><?php foreach (['contribution','payout','refund','deposit','withdrawal','fee','adjustment'] as $type): ?><option value="<?= $type ?>" <?= $filters['type'] === $type ? 'selected' : '' ?>><?= h(t_status($type)) ?></option><?php endforeach; ?></select>
    <select name="status"><option value=""><?= th('All statuses') ?></option><?php foreach (['pending','processing','successful','failed','reversed','refunded'] as $status): ?><option value="<?= $status ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= h(t_status($status)) ?></option><?php endforeach; ?></select>
    <input name="method" value="<?= h($filters['method']) ?>" placeholder="<?= th('Payment method') ?>">
    <button class="btn" type="submit"><?= th('Filter') ?></button>
</form>
<div class="table-wrap">
    <table>
        <thead><tr><th><?= th('Transaction ID') ?></th><th><?= th('Member') ?></th><th><?= th('Equb') ?></th><th><?= th('Type') ?></th><th><?= th('Amount') ?></th><th><?= th('Method') ?></th><th><?= th('Reference') ?></th><th><?= th('Date') ?></th><th><?= th('Status') ?></th><th></th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="10" class="empty"><?= th('No transactions match these filters.') ?></td></tr><?php endif; ?>
        <?php foreach ($rows as $txn): ?>
            <tr>
                <td><?= h($txn['txn_code']) ?></td>
                <td><?= h($txn['full_name'] ?: '—') ?></td>
                <td><?= h($txn['equb_name'] ?: '—') ?></td>
                <td><?= h(t_status($txn['type'])) ?></td>
                <td><?= h(money_format_minor((int) $txn['amount'])) ?></td>
                <td><?= h($txn['payment_method'] ?: '—') ?></td>
                <td><?= h($txn['reference_no'] ?: '—') ?></td>
                <td><?= h($txn['created_at']) ?></td>
                <td><span class="badge <?= h($txn['status']) ?>"><?= h(t_status($txn['status'])) ?></span></td>
                <td><a class="btn secondary btn-sm" href="transaction.php?id=<?= h(txn_public_id($txn)) ?>"><?= th('View') ?></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= pager_html($pager, 'transactions.php?' . http_build_query($filters)) ?>
<?php dash_end(); ?>
