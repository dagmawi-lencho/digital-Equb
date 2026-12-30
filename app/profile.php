<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$member = require_member();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $email = trim((string) ($_POST['email'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    db()->prepare('UPDATE members SET email = ?, address = ? WHERE id = ?')->execute([$email, $address, (int) $member['id']]);
    activity_log((int) $member['id'], 'profile_update', 'Updated email or address');
    flash_set('success', t('Profile updated.'));
    redirect('profile.php');
}

$photo = member_photo_url($member);
dash_start(t('My Profile'), 'user', 'profile.php');
?>
<div class="page-head"><div><h1><?= th('My Profile') ?></h1><p class="muted"><?= th('Identity details from Fayda stay protected. You can update contact fields that the platform stores locally.') ?></p></div></div>
<section class="detail-card profile-hero">
    <?php if ($photo): ?><img src="<?= h($photo) ?>" alt="<?= th('Profile photo') ?>"><?php endif; ?>
    <dl class="dl-grid">
        <div><dt><?= th('Full Name') ?></dt><dd><?= h($member['full_name']) ?></dd></div>
        <div><dt><?= th('Phone Number') ?></dt><dd><?= h($member['phone'] ?: '—') ?></dd></div>
        <div><dt><?= th('Member ID') ?></dt><dd><?= h(member_public_id($member)) ?></dd></div>
        <div><dt><?= th('Registration Date') ?></dt><dd><?= h(ui_date($member['created_at'])) ?></dd></div>
        <div><dt><?= th('Account Status') ?></dt><dd><?= h(t_status($member['status'])) ?></dd></div>
        <div><dt><?= th('VIP Status') ?></dt><dd><?= !empty($member['is_vip']) ? th('VIP') : th('Regular') ?></dd></div>
        <div><dt><?= th('Verification Status') ?></dt><dd><?= !empty($member['fayda_verified_at']) ? th('Fayda verified') : th('Not verified') ?></dd></div>
        <div><dt><?= th('Face Verification') ?></dt><dd><?= !empty($member['face_verified_at']) ? th('Verified') . ' ' . h(ui_date($member['face_verified_at'])) : th('Not recorded') ?></dd></div>
        <div><dt><?= th('Fayda FAN') ?></dt><dd><?= h(mask_fan($member['fan'])) ?></dd></div>
        <div><dt><?= th('Verification date') ?></dt><dd><?= h(ui_date($member['fayda_verified_at'])) ?></dd></div>
        <div><dt><?= th('Date of Birth') ?></dt><dd><?= h($member['dob'] ?: '—') ?></dd></div>
    </dl>
</section>
<form method="post" class="form-card">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <div class="form-grid">
        <div class="field"><label><?= th('Email Address') ?></label><input type="email" name="email" value="<?= h($member['email']) ?>"></div>
        <div class="field"><label><?= th('Address') ?></label><input name="address" value="<?= h($member['address']) ?>"></div>
    </div>
    <p class="muted"><?= th('Phone number is used for login OTP and is not available as a free-text edit.') ?></p>
    <p><button class="btn" type="submit"><?= th('Save profile') ?></button></p>
</form>
<?php $payoutAccount = member_payout_account($member); ?>
<section class="detail-card">
    <h2><?= th('Payout Account') ?></h2>
    <?php if ($payoutAccount): ?>
        <p><?= h(payout_methods()[$payoutAccount['method']]) ?> · <?= h(mask_account($payoutAccount['account'])) ?> · <?= h($payoutAccount['holder']) ?></p>
    <?php else: ?>
        <p class="muted"><?= th('No payout account saved yet.') ?></p>
    <?php endif; ?>
    <p><a class="btn secondary" href="payout-account.php"><?= $payoutAccount ? th('Update payout account') : th('Save payout account') ?></a></p>
</section>
<?php dash_end(); ?>
