<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM members WHERE id = ?');
$stmt->execute([$id]);
$member = $stmt->fetch();
if (!$member || !empty($member['deleted_at'])) {
    flash_set('error', 'Member not found.');
    redirect('members.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    if ($name === '') {
        $error = 'Full name is required.';
    } else {
        db()->prepare('UPDATE members SET full_name = ?, phone = ?, email = ?, address = ? WHERE id = ?')->execute([$name, $phone, $email, $address, $id]);
        audit_log('member_updated', 'member', $id, 'Admin edited member profile');
        flash_set('success', 'Member updated.');
        redirect('member.php?id=' . $id);
    }
}

dash_start('Edit Member', 'admin', 'member-edit.php');
?>
<div class="page-head"><div><h1>Edit Member</h1><p class="muted"><?= h($member['full_name']) ?></p></div></div>
<?php if ($error): ?><p class="banner error"><?= h($error) ?></p><?php endif; ?>
<form method="post" class="form-card">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <div class="form-grid">
        <div class="field"><label>Full Name</label><input name="full_name" value="<?= h($member['full_name']) ?>" required></div>
        <div class="field"><label>Phone Number</label><input name="phone" value="<?= h($member['phone']) ?>"></div>
        <div class="field"><label>Email</label><input type="email" name="email" value="<?= h($member['email']) ?>"></div>
        <div class="field"><label>Address</label><input name="address" value="<?= h($member['address']) ?>"></div>
    </div>
    <p><button class="btn" type="submit">Save changes</button> <a class="btn ghost" href="member.php?id=<?= $id ?>">Cancel</a></p>
</form>
<?php dash_end(); ?>
