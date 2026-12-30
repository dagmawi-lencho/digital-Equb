<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$view = $_GET['view'] ?? 'active';
if (!in_array($view, ['active', 'inactive', 'vip', 'deleted'], true)) {
    $view = 'active';
}
$query = trim((string) ($_GET['q'] ?? ''));
$page = (int) ($_GET['page'] ?? 1);

$where = [];
$params = [];
if ($view === 'active') {
    $where[] = "status = 'active' AND deleted_at IS NULL";
} elseif ($view === 'inactive') {
    $where[] = "status != 'active' AND deleted_at IS NULL";
} elseif ($view === 'vip') {
    $where[] = 'is_vip = 1 AND deleted_at IS NULL';
} else {
    $where[] = 'deleted_at IS NOT NULL';
}
if ($query !== '') {
    $where[] = '(full_name LIKE ? OR fan LIKE ? OR phone LIKE ? OR email LIKE ? OR member_code LIKE ?)';
    $like = '%' . $query . '%';
    array_push($params, $like, '%' . normalize_fan($query) . '%', $like, $like, $like);
}
$sqlWhere = 'WHERE ' . implode(' AND ', $where);
$total = (int) query_value("SELECT COUNT(*) FROM members $sqlWhere", $params);
$pager = paginate($total, $page);
$stmt = db()->prepare("SELECT * FROM members $sqlWhere ORDER BY id DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}");
$stmt->execute($params);
$members = $stmt->fetchAll();

$titles = [
    'active' => t('Active Members'),
    'inactive' => t('Inactive Members'),
    'vip' => t('VIP Members'),
    'deleted' => t('Deleted Members'),
];

dash_start($titles[$view], 'admin', 'members.php');
?>
<div class="page-head">
    <div>
        <h1><?= h($titles[$view]) ?></h1>
        <p class="muted"><?= th('Member records come from Fayda registration and admin updates.') ?></p>
    </div>
    <a class="btn" href="member-add.php"><?= th('Add New Member') ?></a>
</div>
<form method="get" class="filters">
    <input type="hidden" name="view" value="<?= h($view) ?>">
    <input type="search" name="q" value="<?= h($query) ?>" placeholder="<?= th('Search name, FAN, phone, email, or member ID') ?>">
    <button class="btn" type="submit"><?= th('Search') ?></button>
</form>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th><?= th('Member ID') ?></th>
                <th><?= th('Photo') ?></th>
                <th><?= th('Full Name') ?></th>
                <th><?= th('Phone') ?></th>
                <th><?= th('Email') ?></th>
                <th><?= th('Fayda') ?></th>
                <th><?= th('Registered') ?></th>
                <th><?= th('Joined Equbs') ?></th>
                <th><?= th('Contributions') ?></th>
                <th><?= th('Status') ?></th>
                <th><?= th('Actions') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$members): ?>
                <tr><td colspan="11" class="empty"><?= th('No members in this list.') ?></td></tr>
            <?php endif; ?>
            <?php foreach ($members as $member): ?>
                <?php
                $joined = (int) query_value('SELECT COUNT(*) FROM equb_members WHERE member_id = ?', [(int) $member['id']]);
                $photo = member_photo_url($member);
                ?>
                <tr>
                    <td><?= h(member_public_id($member)) ?></td>
                    <td><?php if ($photo): ?><img class="avatar" src="<?= h($photo) ?>" alt=""><?php else: ?>—<?php endif; ?></td>
                    <td>
                        <strong><?= h($member['full_name']) ?></strong>
                        <?php if (!empty($member['is_vip'])): ?><span class="badge vip"><?= th('VIP') ?></span><?php endif; ?>
                    </td>
                    <td><?= h($member['phone'] ?: '—') ?></td>
                    <td><?= h($member['email'] ?: '—') ?></td>
                    <td><?= !empty($member['fayda_verified_at']) ? '<span class="badge verified">' . th('Verified') . '</span>' : '<span class="badge pending">' . th('Pending') . '</span>' ?></td>
                    <td><?= h($member['created_at']) ?></td>
                    <td><?= $joined ?></td>
                    <td><?= h(money_format_minor(member_contribution_total((int) $member['id']))) ?></td>
                    <td><span class="badge <?= h($member['deleted_at'] ? 'deleted' : $member['status']) ?>"><?= h(t_status($member['deleted_at'] ? 'deleted' : $member['status'])) ?></span></td>
                    <td class="row-actions">
                        <a class="btn secondary btn-sm" href="member.php?id=<?= h(member_public_id($member)) ?>"><?= th('View') ?></a>
                        <?php if (!$member['deleted_at']): ?>
                            <a class="btn secondary btn-sm" href="member-edit.php?id=<?= h(member_public_id($member)) ?>"><?= th('Edit') ?></a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= pager_html($pager, 'members.php?view=' . urlencode($view) . '&q=' . urlencode($query)) ?>
<?php dash_end(); ?>
