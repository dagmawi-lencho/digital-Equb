<?php
require_once __DIR__ . '/includes/bootstrap.php';
$member = require_member();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My account | Digital Equb</title>
    <link rel="icon" href="picture/digital_equb_logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-body">
    <main class="member-card">
        <a class="back-home" href="index1.htm">Back to home</a>
        <div class="profile-preview">
            <?php if (!empty($member['photo_path'])): ?>
                <img src="photo.php?id=<?= (int) $member['id'] ?>" alt="Profile photo">
            <?php endif; ?>
            <div>
                <p class="auth-kicker dark">Member account</p>
                <h1><?= h($member['full_name']) ?></h1>
                <?php if (!empty($member['full_name_am'])): ?>
                    <p class="muted"><?= h($member['full_name_am']) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <dl class="profile-details">
            <div><dt>FAN</dt><dd><?= h(format_fan($member['fan'])) ?></dd></div>
            <div><dt>Phone</dt><dd><?= h($member['phone'] ?: 'Not provided') ?></dd></div>
            <div><dt>Address</dt><dd><?= h($member['address'] ?: 'Not provided') ?></dd></div>
            <div><dt>Date of birth</dt><dd><?= h($member['dob'] ?: 'Not provided') ?></dd></div>
            <div><dt>Gender</dt><dd><?= h($member['gender'] ?: 'Not provided') ?></dd></div>
            <div><dt>Status</dt><dd><?= h($member['status']) ?></dd></div>
        </dl>
        <a class="register-button link-button" href="logout.php">Log out</a>
    </main>
</body>
</html>
