<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$query = trim((string) ($_GET['q'] ?? ''));
if ($query !== '') {
    $stmt = db()->prepare('SELECT * FROM members WHERE full_name LIKE ? OR fan LIKE ? OR phone LIKE ? ORDER BY id DESC');
    $like = '%' . $query . '%';
    $stmt->execute([$like, '%' . normalize_fan($query) . '%', $like]);
    $members = $stmt->fetchAll();
} else {
    $members = db()->query('SELECT * FROM members ORDER BY id DESC')->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Members | Digital Equb Admin</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <?php include __DIR__ . '/nav.php'; ?>
    <main class="admin-main">
        <div class="admin-heading">
            <div>
                <h1>Members</h1>
                <p class="muted">People who registered with Fayda OTP.</p>
            </div>
            <form method="get" class="search-form">
                <input type="search" name="q" value="<?= h($query) ?>" placeholder="Search name, FAN, or phone">
                <button type="submit">Search</button>
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Member</th>
                        <th>FAN</th>
                        <th>Phone</th>
                        <th>Age</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$members): ?>
                        <tr><td colspan="6">No members yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($members as $member): ?>
                        <tr>
                            <td>
                                <strong><?= h($member['full_name']) ?></strong><br>
                                <span class="muted"><?= h($member['full_name_am']) ?></span>
                            </td>
                            <td><?= h(format_fan($member['fan'])) ?></td>
                            <td><?= h($member['phone']) ?></td>
                            <td><?= h((string) (age_from_dob($member['dob']) ?? '—')) ?></td>
                            <td><span class="status <?= h($member['status']) ?>"><?= h($member['status']) ?></span></td>
                            <td><a href="member.php?id=<?= (int) $member['id'] ?>">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
