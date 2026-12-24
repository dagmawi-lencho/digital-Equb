<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$total = (int) db()->query('SELECT COUNT(*) FROM members')->fetchColumn();
$active = (int) db()->query("SELECT COUNT(*) FROM members WHERE status = 'active'")->fetchColumn();
$suspended = (int) db()->query("SELECT COUNT(*) FROM members WHERE status = 'suspended'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin dashboard | Digital Equb</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>
    <?php include __DIR__ . '/nav.php'; ?>
    <main class="admin-main">
        <h1>Dashboard</h1>
        <p class="muted">Simple overview for local member management.</p>
        <div class="stat-grid">
            <article><strong><?= $total ?></strong><span>Total members</span></article>
            <article><strong><?= $active ?></strong><span>Active</span></article>
            <article><strong><?= $suspended ?></strong><span>Suspended</span></article>
        </div>
        <p><a href="members.php">Open member management</a></p>
    </main>
</body>
</html>
