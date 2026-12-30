<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$status = $_GET['status'] ?? 'active';
if (!in_array($status, ['active', 'upcoming', 'inactive', 'completed', 'canceled'], true)) {
    $status = 'active';
}
$query = trim((string) ($_GET['q'] ?? ''));
$page = (int) ($_GET['page'] ?? 1);
$params = [$status];
$where = 'status = ?';
if ($query !== '') {
    $where .= ' AND (name LIKE ? OR equb_code LIKE ?)';
    $params[] = '%' . $query . '%';
    $params[] = '%' . $query . '%';
}
$total = (int) query_value("SELECT COUNT(*) FROM equbs WHERE $where", $params);
$pager = paginate($total, $page);
$stmt = db()->prepare("SELECT * FROM equbs WHERE $where ORDER BY id DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}");
$stmt->execute($params);
$equbs = $stmt->fetchAll();
$titles = [
    'active' => t('Active Equbs'),
    'upcoming' => t('Upcoming Equbs'),
    'inactive' => t('Inactive Equbs'),
    'completed' => t('Completed Equbs'),
    'canceled' => t('Canceled Equbs'),
];

dash_start($titles[$status], 'admin', 'equbs.php');
?>
<div class="page-head">
    <div><h1><?= h($titles[$status]) ?></h1><p class="muted"><?= th('Equb records and financial totals are loaded from the database.') ?></p></div>
    <a class="btn" href="equb-create.php"><?= th('Create Equb') ?></a>
</div>
<form method="get" class="filters">
    <input type="hidden" name="status" value="<?= h($status) ?>">
    <input type="search" name="q" value="<?= h($query) ?>" placeholder="<?= th('Search Equb name or ID') ?>">
    <button class="btn" type="submit"><?= th('Search') ?></button>
</form>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th><?= th('Equb ID') ?></th><th><?= th('Name') ?></th><th><?= th('Contribution') ?></th><th><?= th('Members') ?></th><th><?= th('Collected') ?></th><th><?= th('Expected') ?></th><th><?= th('Next contribution') ?></th><th><?= th('Status') ?></th><th><?= th('Actions') ?></th>
            </tr>
        </thead>
        <tbody>
        <?php if (!$equbs): ?><tr><td colspan="9" class="empty"><?= th('No Equbs in this list.') ?></td></tr><?php endif; ?>
        <?php foreach ($equbs as $equb): ?>
            <?php
            $count = equb_member_count((int) $equb['id']);
            $collected = equb_collected((int) $equb['id']);
            $expected = $collected > 0 || $count ? ((int) $equb['contribution_amount'] * max($count, (int) $equb['total_members'])) : 0;
            ?>
            <tr>
                <td><?= h(equb_public_id($equb)) ?></td>
                <td><?= h($equb['name']) ?></td>
                <td><?= h(money_format_minor((int) $equb['contribution_amount'])) ?></td>
                <td><?= $count ?> / <?= (int) $equb['total_members'] ?></td>
                <td><?= h(money_format_minor($collected)) ?></td>
                <td><?= h(money_format_minor($expected)) ?></td>
                <td><?= h($equb['start_date'] ?: t('Due on joining')) ?></td>
                <td><span class="badge <?= h($equb['status']) ?>"><?= h(t_status($equb['status'])) ?></span></td>
                <td><a class="btn secondary btn-sm" href="equb.php?id=<?= h(equb_public_id($equb)) ?>"><?= th('View Details') ?></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= pager_html($pager, 'equbs.php?status=' . urlencode($status) . '&q=' . urlencode($query)) ?>
<?php dash_end(); ?>
