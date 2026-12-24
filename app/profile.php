<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$member = require_member();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $email = trim((string) ($_POST['email'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    db()->prepare('UPDATE members SET email = ?, address = ? WHERE id = ?')->execute([$email, $address, (int) $member['id']]);
    activity_log((int) $member['id'], 'profile_update', 'Updated email or address');
    flash_set('success', 'Profile updated.');
    redirect('profile.php');
}

$photo = member_photo_url($member);
dash_start('My Profile', 'user', 'profile.php');
?>
<div class="page-head"><div><h1>My Profile</h1><p class="muted">Identity details from Fayda stay protected. You can update contact fields that the platform stores locally.</p></div></div>
<section class="detail-card profile-hero">
    <?php if ($photo): ?><img src="<?= h($photo) ?>" alt="Profile photo"><?php endif; ?>
    <dl class="dl-grid">
        <div><dt>Full Name</dt><dd><?= h($member['full_name']) ?></dd></div>
        <div><dt>Phone Number</dt><dd><?= h($member['phone'] ?: '—') ?></dd></div>
        <div><dt>Member ID</dt><dd><?= (int) $member['id'] ?></dd></div>
        <div><dt>Registration Date</dt><dd><?= h(ui_date($member['created_at'])) ?></dd></div>
        <div><dt>Account Status</dt><dd><?= h($member['status']) ?></dd></div>
        <div><dt>VIP Status</dt><dd><?= !empty($member['is_vip']) ? 'VIP' : 'Regular' ?></dd></div>
        <div><dt>Verification Status</dt><dd><?= !empty($member['fayda_verified_at']) ? 'Fayda verified' : 'Not verified' ?></dd></div>
        <div><dt>Face Verification</dt><dd><?= !empty($member['face_verified_at']) ? 'Verified on ' . h(ui_date($member['face_verified_at'])) : 'Not recorded' ?></dd></div>
        <div><dt>Fayda FAN</dt><dd><?= h(mask_fan($member['fan'])) ?></dd></div>
        <div><dt>Verification date</dt><dd><?= h(ui_date($member['fayda_verified_at'])) ?></dd></div>
        <div><dt>Date of Birth</dt><dd><?= h($member['dob'] ?: '—') ?></dd></div>
    </dl>
</section>
<form method="post" class="form-card">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <div class="form-grid">
        <div class="field"><label>Email Address</label><input type="email" name="email" value="<?= h($member['email']) ?>"></div>
        <div class="field"><label>Address</label><input name="address" value="<?= h($member['address']) ?>"></div>
    </div>
    <p class="muted">Phone number is used for login OTP and is not available as a free-text edit.</p>
    <p><button class="btn" type="submit">Save profile</button></p>
</form>
<?php dash_end(); ?>
