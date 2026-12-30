<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$member = require_member();
$q = trim((string) ($_GET['q'] ?? ''));
$from = trim((string) ($_GET['from'] ?? ''));
$to = trim((string) ($_GET['to'] ?? ''));
$equbId = (int) ($_GET['equb_id'] ?? 0);
$type = trim((string) ($_GET['type'] ?? ''));
$page = (int) ($_GET['page'] ?? 1);
$where = ['t.member_id = ?'];
$params = [(int) $member['id']];
if ($q !== '') { $where[] = '(t.txn_code LIKE ? OR t.reference_no LIKE ?)'; $params[] = '%' . $q . '%'; $params[] = '%' . $q . '%'; }
if ($from !== '') { $where[] = 'date(t.created_at) >= date(?)'; $params[] = $from; }
if ($to !== '') { $where[] = 'date(t.created_at) <= date(?)'; $params[] = $to; }
if ($equbId) { $where[] = 't.equb_id = ?'; $params[] = $equbId; }
if ($type !== '') { $where[] = 't.type = ?'; $params[] = $type; }
$sqlWhere = implode(' AND ', $where);
$total = (int) query_value("SELECT COUNT(*) FROM transactions t WHERE $sqlWhere", $params);
$pager = paginate($total, $page);
$stmt = db()->prepare("SELECT t.*, e.name AS equb_name FROM transactions t LEFT JOIN equbs e ON e.id = t.equb_id WHERE $sqlWhere ORDER BY t.id DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}");
$stmt->execute($params);
$rows = $stmt->fetchAll();
$equbs = db()->prepare('SELECT e.id, e.name FROM equb_members em JOIN equbs e ON e.id = em.equb_id WHERE em.member_id = ?');
$equbs->execute([(int) $member['id']]);
$equbs = $equbs->fetchAll();

dash_start(t('Transactions'), 'user', 'transactions.php');
?>
<div class="page-head"><div><h1><?= th('My Transactions') ?></h1><p class="muted"><?= th('You can view only your own financial records.') ?></p></div></div>
<form method="get" class="filters">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="<?= th('Search ID or reference') ?>">
    <input type="date" name="from" value="<?= h($from) ?>">
    <input type="date" name="to" value="<?= h($to) ?>">
    <select name="equb_id"><option value=""><?= th('All Equbs') ?></option><?php foreach ($equbs as $equb): ?><option value="<?= (int) $equb['id'] ?>" <?= $equbId === (int) $equb['id'] ? 'selected' : '' ?>><?= h($equb['name']) ?></option><?php endforeach; ?></select>
    <select name="type"><option value=""><?= th('All types') ?></option><?php foreach (['contribution','payout','refund','deposit','withdrawal','fee','adjustment'] as $item): ?><option value="<?= $item ?>" <?= $type === $item ? 'selected' : '' ?>><?= h(t_status($item)) ?></option><?php endforeach; ?></select>
    <button class="btn" type="submit"><?= th('Filter') ?></button>
</form>
<?php if (!$rows): ?><div class="empty-card"><?= th('No transactions found.') ?></div><?php endif; ?>
<div class="txn-list">
    <?php foreach ($rows as $txn): ?>
        <article class="txn-card">
            <div>
                <strong><?= h($txn['equb_name'] ?: $txn['txn_code']) ?></strong>
                <span class="muted"><?= h($txn['txn_code']) ?> · <?= h(t_status($txn['type'])) ?> · <?= h(ui_date($txn['created_at'])) ?></span>
            </div>
            <div class="txn-card-side">
                <strong><?= h(money_format_minor((int) $txn['amount'])) ?></strong>
                <span class="badge <?= h($txn['status']) ?>"><?= h(t_status($txn['status'])) ?></span>
            </div>
            <a class="btn secondary btn-sm" href="transaction.php?id=<?= h(txn_public_id($txn)) ?>"><?= th('View receipt') ?></a>
        </article>
    <?php endforeach; ?>
</div>
<?= pager_html($pager, 'transactions.php?' . http_build_query(['q' => $q, 'from' => $from, 'to' => $to, 'equb_id' => $equbId, 'type' => $type])) ?>
<?php dash_end(); ?>
