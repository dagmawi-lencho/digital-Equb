<?php
$current = basename($_SERVER['SCRIPT_NAME']);
?>
<aside class="admin-nav">
    <a class="admin-brand" href="index.php">Digital Equb Admin</a>
    <a class="<?= $current === 'index.php' ? 'active' : '' ?>" href="index.php">Dashboard</a>
    <a class="<?= $current === 'members.php' || $current === 'member.php' ? 'active' : '' ?>" href="members.php">Members</a>
    <a class="<?= $current === 'settings.php' ? 'active' : '' ?>" href="settings.php">Settings</a>
    <a href="logout.php">Log out</a>
</aside>
