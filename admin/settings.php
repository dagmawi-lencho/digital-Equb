<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $fields = ['system_name','system_description','support_email','support_phone','business_address','website_url','currency','timezone','language'];
    $agreement = trim((string) ($_POST['join_agreement'] ?? ''));
    if ($agreement === '') {
        flash_set('error', t('The join agreement cannot be empty.'));
        redirect('settings.php');
    }
    foreach ($fields as $field) {
        $value = trim((string) ($_POST[$field] ?? ''));
        if ($field === 'language') {
            $value = app_normalize_lang($value);
            $_SESSION['ui_lang'] = $value;
            setcookie('ui_lang', $value, [
                'expires' => time() + 60 * 60 * 24 * 365,
                'path' => '/',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443'),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
        set_setting($field, $value);
    }
    set_setting('join_agreement', $agreement);
    foreach (['logo' => 'system_logo', 'favicon' => 'system_favicon'] as $input => $settingKey) {
        if (!empty($_FILES[$input]['tmp_name']) && is_uploaded_file($_FILES[$input]['tmp_name'])) {
            $ext = strtolower(pathinfo((string) $_FILES[$input]['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'ico'], true)) {
                $path = 'branding/' . $settingKey . '.' . $ext;
                move_uploaded_file($_FILES[$input]['tmp_name'], dirname(__DIR__) . '/data/' . $path);
                set_setting($settingKey, $path);
            }
        }
    }
    audit_log('settings_updated', 'settings', null, 'General settings saved');
    flash_set('success', t('General settings saved.'));
    redirect('settings.php');
}

dash_start(t('General Settings'), 'admin', 'settings.php');
?>
<div class="page-head"><div><h1><?= th('General Settings') ?></h1><p class="muted"><?= th('System name and branding are used across the dashboards.') ?></p></div></div>
<form method="post" enctype="multipart/form-data" class="form-card">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <div class="form-grid">
        <div class="field"><label><?= th('System Name') ?></label><input name="system_name" value="<?= h(setting('system_name')) ?>" required></div>
        <div class="field"><label><?= th('Website URL') ?></label><input name="website_url" value="<?= h(setting('website_url')) ?>"></div>
        <div class="field full"><label><?= th('System Description') ?></label><textarea name="system_description"><?= h(setting('system_description')) ?></textarea></div>
        <div class="field"><label><?= th('System Logo') ?></label><input type="file" name="logo" accept="image/*"></div>
        <div class="field"><label><?= th('Favicon') ?></label><input type="file" name="favicon" accept="image/*,.ico"></div>
        <div class="field"><label><?= th('Support Email') ?></label><input type="email" name="support_email" value="<?= h(setting('support_email')) ?>"></div>
        <div class="field"><label><?= th('Support Phone') ?></label><input name="support_phone" value="<?= h(setting('support_phone')) ?>"></div>
        <div class="field full"><label><?= th('Business Address') ?></label><input name="business_address" value="<?= h(setting('business_address')) ?>"></div>
        <div class="field"><label><?= th('Default Currency') ?></label><input name="currency" value="<?= h(setting('currency')) ?>"></div>
        <div class="field"><label><?= th('Default Timezone') ?></label><input name="timezone" value="<?= h(setting('timezone')) ?>"></div>
        <div class="field"><label><?= th('System Language') ?></label>
            <select name="language">
                <?php foreach (app_languages() as $code => $label): ?>
                    <option value="<?= h($code) ?>" <?= app_normalize_lang((string) setting('language', 'en')) === $code ? 'selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="field full">
        <label for="join_agreement"><?= th('Join agreement') ?></label>
        <p class="muted"><?= th('Members must read this agreement before joining an Equb.') ?></p>
        <textarea id="join_agreement" name="join_agreement" rows="18" required><?= h(join_agreement_text()) ?></textarea>
    </div>
    <p><button class="btn" type="submit"><?= th('Save settings') ?></button></p>
</form>
<?php dash_end(); ?>
