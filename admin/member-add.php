<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $fan = normalize_fan((string) ($_POST['fan'] ?? ''));
    $name = trim((string) ($_POST['full_name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));

    if (!is_valid_fan($fan) || $name === '') {
        $error = t('A 16-digit FAN and full name are required.');
    } elseif (!is_valid_login_phone($phone)) {
        $error = t('A valid phone number is required so the member can log in.');
    } elseif (find_member_by_fan($fan)) {
        $error = t('A member with this FAN already exists.');
    } elseif (phone_is_registered($phone)) {
        $error = t('A member with this phone number already exists.');
    } else {
        $stmt = db()->prepare('INSERT INTO members (member_code, fan, full_name, phone, email, address, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([next_member_code(), $fan, $name, $phone, $email, $address, 'active', date('c')]);
        $id = (int) db()->lastInsertId();
        audit_log('member_created', 'member', $id, 'Admin created member record');
        sms_notify_registration($id);
        flash_set('success', t('Member added. They log in with phone OTP.'));
        redirect('member.php?id=' . rawurlencode(member_public_id($id)));
    }
}

dash_start(t('Add Member'), 'admin', 'member-add.php');
?>
<div class="page-head"><div><h1><?= th('Add New Member') ?></h1><p class="muted"><?= th('Public registration uses Fayda FAN. Members log in with phone OTP. This form creates a local member record.') ?></p></div></div>
<?php if ($error): ?><p class="banner error"><?= h($error) ?></p><?php endif; ?>
<form method="post" class="form-card">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <div class="form-grid">
        <div class="field"><label for="fan"><?= th('Fayda FAN') ?></label><input id="fan" name="fan" required maxlength="19"></div>
        <div class="field"><label for="full_name"><?= th('Full Name') ?></label><input id="full_name" name="full_name" required></div>
        <div class="field"><label for="phone"><?= th('Phone Number') ?></label><input id="phone" name="phone" required></div>
        <div class="field"><label for="email"><?= th('Email') ?></label><input type="email" id="email" name="email"></div>
        <div class="field full"><label for="address"><?= th('Address') ?></label><input id="address" name="address"></div>
    </div>
    <p><button class="btn" type="submit"><?= th('Create member') ?></button></p>
</form>
<?php dash_end(); ?>
