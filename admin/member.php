<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM members WHERE id = ?');
$stmt->execute([$id]);
$member = $stmt->fetch();

if (!$member) {
    header('Location: members.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $status = ($_POST['status'] ?? '') === 'suspended' ? 'suspended' : 'active';
    $update = db()->prepare('UPDATE members SET status = ? WHERE id = ?');
    $update->execute([$status, $id]);
    header('Location: member.php?id=' . $id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($member['full_name']) ?> | Digital Equb Admin</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <?php include __DIR__ . '/nav.php'; ?>
    <main class="admin-main">
        <p><a href="members.php">Back to members</a></p>
        <div class="member-detail">
            <?php if (!empty($member['photo_path'])): ?>
                <img src="../photo.php?id=<?= (int) $member['id'] ?>" alt="Profile photo">
            <?php endif; ?>
            <div>
                <h1><?= h($member['full_name']) ?></h1>
                <p class="muted"><?= h($member['full_name_am']) ?></p>
                <dl>
                    <div><dt>FAN</dt><dd><?= h(format_fan($member['fan'])) ?></dd></div>
                    <div><dt>Phone</dt><dd><?= h($member['phone'] ?: 'Not provided') ?></dd></div>
                    <div><dt>Address</dt><dd><?= h($member['address'] ?: 'Not provided') ?></dd></div>
                    <div><dt>Date of birth</dt><dd><?= h($member['dob'] ?: 'Not provided') ?></dd></div>
                    <div><dt>Age</dt><dd><?= h((string) (age_from_dob($member['dob']) ?? '—')) ?></dd></div>
                    <div><dt>Gender</dt><dd><?= h($member['gender'] ?: 'Not provided') ?></dd></div>
                    <div><dt>Registered</dt><dd><?= h($member['created_at']) ?></dd></div>
                    <div><dt>Status</dt><dd><?= h($member['status']) ?></dd></div>
                </dl>
                <form method="post" class="status-form">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                    <?php if ($member['status'] === 'active'): ?>
                        <input type="hidden" name="status" value="suspended">
                        <button type="submit">Suspend member</button>
                    <?php else: ?>
                        <input type="hidden" name="status" value="active">
                        <button type="submit">Activate member</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
