<?php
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
    $where[] = '(full_name LIKE ? OR fan LIKE ? OR phone LIKE ? OR email LIKE ?)';
    $like = '%' . $query . '%';
    array_push($params, $like, '%' . normalize_fan($query) . '%', $like, $like);
}
$sqlWhere = 'WHERE ' . implode(' AND ', $where);
$total = (int) query_value("SELECT COUNT(*) FROM members $sqlWhere", $params);
$pager = paginate($total, $page);
$stmt = db()->prepare("SELECT * FROM members $sqlWhere ORDER BY id DESC LIMIT {$pager['per_page']} OFFSET {$pager['offset']}");
$stmt->execute($params);
$members = $stmt->fetchAll();

$titles = [
    'active' => 'Active Members',
    'inactive' => 'Inactive Members',
    'vip' => 'VIP Members',
    'deleted' => 'Deleted Members',
];

dash_start($titles[$view], 'admin', 'members.php');
?>
<div class="page-head">
    <div>
        <h1><?= h($titles[$view]) ?></h1>
        <p class="muted">Member records come from Fayda registration and admin updates.</p>
    </div>
    <a class="btn" href="member-add.php">Add New Member</a>
</div>
<form method="get" class="filters">
    <input type="hidden" name="view" value="<?= h($view) ?>">
    <input type="search" name="q" value="<?= h($query) ?>" placeholder="Search name, FAN, phone, or email">
    <button class="btn" type="submit">Search</button>
</form>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Member ID</th>
                <th>Photo</th>
                <th>Full Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Fayda</th>
                <th>Registered</th>
                <th>Joined Equbs</th>
                <th>Contributions</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$members): ?>
                <tr><td colspan="11" class="empty">No members in this list.</td></tr>
            <?php endif; ?>
            <?php foreach ($members as $member): ?>
                <?php
                $joined = (int) query_value('SELECT COUNT(*) FROM equb_members WHERE member_id = ?', [(int) $member['id']]);
                $photo = member_photo_url($member);
                ?>
                <tr>
                    <td><?= (int) $member['id'] ?></td>
                    <td><?php if ($photo): ?><img class="avatar" src="<?= h($photo) ?>" alt=""><?php else: ?>—<?php endif; ?></td>
                    <td>
                        <strong><?= h($member['full_name']) ?></strong>
                        <?php if (!empty($member['is_vip'])): ?><span class="badge vip">VIP</span><?php endif; ?>
                    </td>
                    <td><?= h($member['phone'] ?: '—') ?></td>
                    <td><?= h($member['email'] ?: '—') ?></td>
                    <td><?= !empty($member['fayda_verified_at']) ? '<span class="badge verified">Verified</span>' : '<span class="badge pending">Pending</span>' ?></td>
                    <td><?= h($member['created_at']) ?></td>
                    <td><?= $joined ?></td>
                    <td><?= h(money_format_minor(member_contribution_total((int) $member['id']))) ?></td>
                    <td><span class="badge <?= h($member['deleted_at'] ? 'deleted' : $member['status']) ?>"><?= h($member['deleted_at'] ? 'deleted' : $member['status']) ?></span></td>
                    <td class="row-actions">
                        <a href="member.php?id=<?= (int) $member['id'] ?>">View</a>
                        <?php if (!$member['deleted_at']): ?>
                            <a href="member-edit.php?id=<?= (int) $member['id'] ?>">Edit</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= pager_html($pager, 'members.php?view=' . urlencode($view) . '&q=' . urlencode($query)) ?>
<?php dash_end(); ?>
