<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $fields = ['system_name','system_description','support_email','support_phone','business_address','website_url','currency','timezone','language'];
    foreach ($fields as $field) {
        set_setting($field, trim((string) ($_POST[$field] ?? '')));
    }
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
    flash_set('success', 'General settings saved.');
    redirect('settings.php');
}

dash_start('General Settings', 'admin', 'settings.php');
?>
<div class="page-head"><div><h1>General Settings</h1><p class="muted">System name and branding are used across the dashboards.</p></div></div>
<form method="post" enctype="multipart/form-data" class="form-card">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <div class="form-grid">
        <div class="field"><label>System Name</label><input name="system_name" value="<?= h(setting('system_name')) ?>" required></div>
        <div class="field"><label>Website URL</label><input name="website_url" value="<?= h(setting('website_url')) ?>"></div>
        <div class="field full"><label>System Description</label><textarea name="system_description"><?= h(setting('system_description')) ?></textarea></div>
        <div class="field"><label>System Logo</label><input type="file" name="logo" accept="image/*"></div>
        <div class="field"><label>Favicon</label><input type="file" name="favicon" accept="image/*,.ico"></div>
        <div class="field"><label>Support Email</label><input type="email" name="support_email" value="<?= h(setting('support_email')) ?>"></div>
        <div class="field"><label>Support Phone</label><input name="support_phone" value="<?= h(setting('support_phone')) ?>"></div>
        <div class="field full"><label>Business Address</label><input name="business_address" value="<?= h(setting('business_address')) ?>"></div>
        <div class="field"><label>Default Currency</label><input name="currency" value="<?= h(setting('currency')) ?>"></div>
        <div class="field"><label>Default Timezone</label><input name="timezone" value="<?= h(setting('timezone')) ?>"></div>
        <div class="field"><label>System Language</label><input name="language" value="<?= h(setting('language')) ?>"></div>
    </div>
    <p><button class="btn" type="submit">Save settings</button></p>
</form>
<?php dash_end(); ?>
