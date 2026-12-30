<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$id = resolve_member_id($_GET['id'] ?? '');
$stmt = db()->prepare('SELECT * FROM members WHERE id = ?');
$stmt->execute([$id]);
$member = $stmt->fetch();
if (!$member || !empty($member['deleted_at'])) {
    flash_set('error', t('Member not found.'));
    redirect('members.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    if ($name === '') {
        $error = t('Full name is required.');
    } else {
        db()->prepare('UPDATE members SET full_name = ?, phone = ?, email = ?, address = ? WHERE id = ?')->execute([$name, $phone, $email, $address, $id]);
        audit_log('member_updated', 'member', $id, 'Admin edited member profile');
        flash_set('success', t('Member updated.'));
        redirect('member.php?id=' . rawurlencode(member_public_id($member)));
    }
}

dash_start(t('Edit Member'), 'admin', 'member-edit.php');
?>
<div class="page-head"><div><h1><?= th('Edit Member') ?></h1><p class="muted"><?= h($member['full_name']) ?></p></div></div>
<?php if ($error): ?><p class="banner error"><?= h($error) ?></p><?php endif; ?>
<form method="post" class="form-card">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <div class="form-grid">
        <div class="field"><label><?= th('Full Name') ?></label><input name="full_name" value="<?= h($member['full_name']) ?>" required></div>
        <div class="field"><label><?= th('Phone Number') ?></label><input name="phone" value="<?= h($member['phone']) ?>"></div>
        <div class="field"><label><?= th('Email') ?></label><input type="email" name="email" value="<?= h($member['email']) ?>"></div>
        <div class="field"><label><?= th('Address') ?></label><input name="address" value="<?= h($member['address']) ?>"></div>
    </div>
    <p><button class="btn" type="submit"><?= th('Save changes') ?></button> <a class="btn ghost" href="member.php?id=<?= h(member_public_id($member)) ?>"><?= th('Cancel') ?></a></p>
</form>
<?php dash_end(); ?>
