<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'save') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $provider = trim((string) ($_POST['provider'] ?? ''));
        $base = trim((string) ($_POST['base_url'] ?? ''));
        $env = trim((string) ($_POST['environment'] ?? 'sandbox'));
        if ($name === '' || $provider === '') {
            flash_set('error', t('Integration name and provider are required.'));
        } else {
            if ($id) {
                $current = db()->prepare('SELECT * FROM integrations WHERE id = ?');
                $current->execute([$id]);
                $row = $current->fetch();
                $apiKey = trim((string) ($_POST['api_key'] ?? '')) !== '' ? trim((string) $_POST['api_key']) : ($row['api_key'] ?? '');
                $secret = trim((string) ($_POST['client_secret'] ?? '')) !== '' ? trim((string) $_POST['client_secret']) : ($row['client_secret'] ?? '');
                db()->prepare('UPDATE integrations SET name = ?, provider = ?, base_url = ?, client_id = ?, client_secret = ?, api_key = ?, environment = ? WHERE id = ?')
                    ->execute([$name, $provider, $base, trim((string) ($_POST['client_id'] ?? '')), $secret, $apiKey, $env, $id]);
            } else {
                db()->prepare('INSERT INTO integrations (name, provider, category, base_url, client_id, client_secret, api_key, environment, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$name, $provider, trim((string) ($_POST['category'] ?? 'other')), $base, trim((string) ($_POST['client_id'] ?? '')), trim((string) ($_POST['client_secret'] ?? '')), trim((string) ($_POST['api_key'] ?? '')), $env, 'inactive', date('c')]);
                $id = (int) db()->lastInsertId();
            }
            if ($provider === 'fayda') {
                set_setting('fayda_api_base', $base !== '' ? $base : 'https://verify.benstark.site');
                if (trim((string) ($_POST['api_key'] ?? '')) !== '') {
                    set_setting('fayda_api_key', trim((string) $_POST['api_key']));
                }
            }
            if ($provider === 'verify_et') {
                set_setting('verify_et_api_base', $base !== '' ? $base : 'https://verify.et');
                if (trim((string) ($_POST['api_key'] ?? '')) !== '') {
                    set_setting('verify_et_api_key', trim((string) $_POST['api_key']));
                    db()->prepare("UPDATE integrations SET status = 'active' WHERE id = ?")->execute([$id]);
                }
            }
            if ($provider === 'geezsms') {
                set_setting('geezsms_api_base', $base !== '' ? $base : 'https://api.geezsms.com/api/v1');
                if (trim((string) ($_POST['api_key'] ?? '')) !== '') {
                    set_setting('geezsms_token', geezsms_extract_token(trim((string) $_POST['api_key'])));
                    db()->prepare("UPDATE integrations SET status = 'active', api_key = ? WHERE id = ?")->execute([geezsms_token(), $id]);
                }
            }
            audit_log('integration_saved', 'integration', $id, $provider);
            flash_set('success', t('Integration saved. Secrets stay on the server.'));
        }
    } elseif ($action === 'toggle' && $id) {
        $status = query_value('SELECT status FROM integrations WHERE id = ?', [$id]) === 'active' ? 'inactive' : 'active';
        db()->prepare('UPDATE integrations SET status = ? WHERE id = ?')->execute([$status, $id]);
        audit_log('integration_status', 'integration', $id, $status);
        flash_set('success', t('Integration status updated.'));
    } elseif ($action === 'test' && $id) {
        $rowStmt = db()->prepare('SELECT * FROM integrations WHERE id = ?');
        $rowStmt->execute([$id]);
        $row = $rowStmt->fetch();
        if (!$row || empty($row['api_key']) && empty($row['client_secret'])) {
            flash_set('error', t('This integration is not connected. Add credentials first.'));
        } elseif ($row['provider'] === 'fayda') {
            $ok = trim((string) setting('fayda_api_key')) !== '';
            db()->prepare('UPDATE integrations SET last_verified_at = ? WHERE id = ?')->execute([date('c'), $id]);
            flash_set($ok ? 'success' : 'error', $ok ? t('Fayda credentials are stored. Live OTP still depends on the remote service.') : t('Fayda API key is missing.'));
        } elseif ($row['provider'] === 'verify_et') {
            $test = verifyet_test_connection();
            db()->prepare('UPDATE integrations SET last_verified_at = ?, last_success_at = CASE WHEN ? = 1 THEN ? ELSE last_success_at END, status = CASE WHEN ? = 1 THEN ? ELSE status END WHERE id = ?')
                ->execute([date('c'), $test['ok'] ? 1 : 0, date('c'), $test['ok'] ? 1 : 0, 'active', $id]);
            flash_set($test['ok'] ? 'success' : 'error', $test['message']);
        } elseif ($row['provider'] === 'geezsms') {
            $test = geezsms_test_connection();
            db()->prepare('UPDATE integrations SET last_verified_at = ?, last_success_at = CASE WHEN ? = 1 THEN ? ELSE last_success_at END, status = CASE WHEN ? = 1 THEN ? ELSE status END WHERE id = ?')
                ->execute([date('c'), $test['ok'] ? 1 : 0, date('c'), $test['ok'] ? 1 : 0, 'active', $id]);
            flash_set($test['ok'] ? 'success' : 'error', $test['message']);
        } else {
            flash_set('error', t('{name} is configured locally. Join payments are verified through Verify.ET.', ['name' => $row['name']]));
        }
    } elseif ($action === 'save_verify_et') {
        $key = trim((string) ($_POST['verify_et_api_key'] ?? ''));
        $secret = trim((string) ($_POST['verify_et_webhook_secret'] ?? ''));
        if ($key !== '') {
            set_setting('verify_et_api_key', $key);
        }
        if ($secret !== '') {
            set_setting('verify_et_webhook_secret', $secret);
        }
        $storedKey = verifyet_api_key();
        $row = db()->query("SELECT id FROM integrations WHERE provider = 'verify_et'")->fetch();
        if ($row) {
            db()->prepare('UPDATE integrations SET api_key = ?, base_url = ?, environment = ?, status = ? WHERE id = ?')
                ->execute([$storedKey, 'https://verify.et', 'production', $storedKey !== '' ? 'active' : 'inactive', (int) $row['id']]);
        }
        audit_log('integration_saved', 'integration', $row ? (int) $row['id'] : null, 'verify_et');
        flash_set($storedKey !== '' ? 'success' : 'error', $storedKey !== '' ? t('Verify.ET key saved. Join payments will be checked for CBE and Telebirr.') : t('Enter the Verify.ET API key.'));
    } elseif ($action === 'test_verify_et') {
        $test = verifyet_test_connection();
        $row = db()->query("SELECT id FROM integrations WHERE provider = 'verify_et'")->fetch();
        if ($row) {
            db()->prepare('UPDATE integrations SET last_verified_at = ?, last_success_at = CASE WHEN ? = 1 THEN ? ELSE last_success_at END WHERE id = ?')
                ->execute([date('c'), $test['ok'] ? 1 : 0, date('c'), (int) $row['id']]);
        }
        flash_set($test['ok'] ? 'success' : 'error', $test['message']);
    } elseif ($action === 'save_geezsms') {
        $token = geezsms_extract_token(trim((string) ($_POST['geezsms_token'] ?? '')));
        $shortcode = trim((string) ($_POST['geezsms_shortcode_id'] ?? ''));
        if ($token !== '') {
            set_setting('geezsms_token', $token);
        }
        set_setting('geezsms_shortcode_id', $shortcode);
        $storedToken = geezsms_token();
        $row = db()->query("SELECT id FROM integrations WHERE provider = 'geezsms'")->fetch();
        if ($row) {
            db()->prepare('UPDATE integrations SET api_key = ?, base_url = ?, environment = ?, status = ? WHERE id = ?')
                ->execute([$storedToken, 'https://api.geezsms.com/api/v1', 'production', $storedToken !== '' ? 'active' : 'inactive', (int) $row['id']]);
        }
        audit_log('integration_saved', 'integration', $row ? (int) $row['id'] : null, 'geezsms');
        flash_set($storedToken !== '' ? 'success' : 'error', $storedToken !== '' ? t('GeezSMS token saved. SMS will send for registration, joins, draws, and other Equb alerts.') : t('Enter the GeezSMS token.'));
    } elseif ($action === 'test_geezsms') {
        $test = geezsms_test_connection();
        $row = db()->query("SELECT id FROM integrations WHERE provider = 'geezsms'")->fetch();
        if ($row) {
            db()->prepare('UPDATE integrations SET last_verified_at = ?, last_success_at = CASE WHEN ? = 1 THEN ? ELSE last_success_at END WHERE id = ?')
                ->execute([date('c'), $test['ok'] ? 1 : 0, date('c'), (int) $row['id']]);
        }
        flash_set($test['ok'] ? 'success' : 'error', $test['message']);
    } elseif ($action === 'send_test_sms') {
        $phone = trim((string) ($_POST['test_phone'] ?? ''));
        $result = geezsms_send(null, $phone, 'Digital Equb test SMS from GeezSMS.', 'test');
        flash_set(!empty($result['ok']) ? 'success' : 'error', t((string) ($result['message'] ?? 'Could not send the test SMS.')));
    } elseif ($action === 'demo') {
        set_setting('demo_mode', isset($_POST['demo_mode']) ? '1' : '0');
        flash_set('success', t('Demo mode updated.'));
    }
    redirect('integrations.php');
}

$integrations = db()->query('SELECT * FROM integrations ORDER BY id')->fetchAll();
$editId = (int) ($_GET['edit'] ?? 0);
$edit = null;
foreach ($integrations as $row) {
    if ((int) $row['id'] === $editId) {
        $edit = $row;
    }
}

dash_start(t('API Integrations'), 'admin', 'integrations.php');
?>
<div class="page-head"><div><h1><?= th('API Integrations') ?></h1><p class="muted"><?= th('Secrets are stored on the server and shown only in masked form.') ?></p></div></div>
<section class="form-card">
    <h2><?= th('Verify.ET payment checks') ?></h2>
    <p class="muted"><?= th('Users pay Equb joins with CBE or Telebirr only. Paste the Verify.ET API key here. The key stays on the server.') ?></p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_verify_et">
        <div class="form-grid">
            <div class="field"><label><?= th('Verify.ET API Key') ?></label><input type="password" name="verify_et_api_key" autocomplete="off" placeholder="<?= h(mask_secret(setting('verify_et_api_key'))) ?>"></div>
            <div class="field"><label><?= th('Webhook secret') ?> <span class="muted">(<?= th('optional') ?>)</span></label><input type="password" name="verify_et_webhook_secret" autocomplete="off" placeholder="<?= h(mask_secret(setting('verify_et_webhook_secret'))) ?>"></div>
        </div>
        <p>
            <button class="btn" type="submit"><?= th('Save Verify.ET key') ?></button>
        </p>
    </form>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="test_verify_et">
        <button class="btn secondary" type="submit"><?= th('Test Verify.ET connection') ?></button>
    </form>
</section>
<section class="form-card">
    <h2><?= th('GeezSMS alerts') ?></h2>
    <p class="muted"><?= th('Paste the GeezSMS token from dashboard.geezsms.com. The token stays on the server. Leave the short code empty to use the Geez default.') ?></p>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_geezsms">
        <div class="form-grid">
            <div class="field"><label><?= th('GeezSMS token') ?></label><input type="password" name="geezsms_token" autocomplete="off" placeholder="<?= h(mask_secret(geezsms_token())) ?>"></div>
            <div class="field"><label><?= th('Short code ID') ?> <span class="muted">(<?= th('optional') ?>)</span></label><input name="geezsms_shortcode_id" value="<?= h(setting('geezsms_shortcode_id')) ?>" autocomplete="off"></div>
        </div>
        <p><button class="btn" type="submit"><?= th('Save GeezSMS token') ?></button></p>
    </form>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="test_geezsms">
        <button class="btn secondary" type="submit"><?= th('Test GeezSMS connection') ?></button>
    </form>
    <form method="post" class="filters">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="send_test_sms">
        <input name="test_phone" placeholder="<?= th('09XXXXXXXX or 2519XXXXXXXX') ?>" required>
        <button class="btn secondary" type="submit"><?= th('Send test SMS') ?></button>
    </form>
</section>
<section class="panel">
    <h2><?= th('Configured integrations') ?></h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th><?= th('Name') ?></th><th><?= th('Provider') ?></th><th><?= th('Environment') ?></th><th><?= th('API Key') ?></th><th><?= th('Status') ?></th><th><?= th('Last verified') ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($integrations as $row): ?>
                <tr>
                    <td><?= h($row['name']) ?></td>
                    <td><?= h($row['provider']) ?></td>
                    <td><?= h(t(ucfirst((string) $row['environment']))) ?></td>
                    <td><?= h(mask_secret($row['api_key'] ?: $row['client_secret'])) ?></td>
                    <td><span class="badge <?= $row['status'] === 'active' ? 'active' : 'inactive' ?>"><?= h(t_status($row['status'])) ?></span></td>
                    <td><?= h($row['last_verified_at'] ?: t('Never')) ?></td>
                    <td class="row-actions">
                        <a class="btn secondary btn-sm" href="integrations.php?edit=<?= (int) $row['id'] ?>"><?= th('Configure') ?></a>
                        <form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="test"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn ghost" type="submit"><?= th('Test') ?></button></form>
                        <form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn ghost" type="submit"><?= $row['status'] === 'active' ? th('Deactivate') : th('Activate') ?></button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<section class="form-card">
    <h2><?= $edit ? th('Update credentials') : th('Add integration') ?></h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
        <div class="form-grid">
            <div class="field"><label><?= th('Integration Name') ?></label><input name="name" value="<?= h($edit['name'] ?? '') ?>" required></div>
            <div class="field"><label><?= th('Provider') ?></label><input name="provider" value="<?= h($edit['provider'] ?? '') ?>" placeholder="fayda, verify_et" required></div>
            <div class="field"><label><?= th('Category') ?></label><input name="category" value="<?= h($edit['category'] ?? 'other') ?>"></div>
            <div class="field"><label><?= th('API Base URL') ?></label><input name="base_url" value="<?= h($edit['base_url'] ?? '') ?>"></div>
            <div class="field"><label><?= th('Client ID') ?></label><input name="client_id" value="<?= h($edit['client_id'] ?? '') ?>"></div>
            <div class="field"><label><?= th('Client Secret') ?></label><input name="client_secret" placeholder="<?= $edit ? h(mask_secret($edit['client_secret'])) : '' ?>"></div>
            <div class="field"><label><?= th('API Key') ?></label><input name="api_key" placeholder="<?= $edit ? h(mask_secret($edit['api_key'])) : '' ?>"></div>
            <div class="field"><label><?= th('Environment') ?></label>
                <select name="environment">
                    <option value="sandbox" <?= (($edit['environment'] ?? '') === 'sandbox') ? 'selected' : '' ?>><?= th('Sandbox') ?></option>
                    <option value="production" <?= (($edit['environment'] ?? '') === 'production') ? 'selected' : '' ?>><?= th('Production') ?></option>
                </select>
            </div>
        </div>
        <p><button class="btn" type="submit"><?= th('Save integration') ?></button></p>
    </form>
</section>
<section class="form-card">
    <h2><?= th('Local Fayda testing') ?></h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="demo">
        <label class="check"><input type="checkbox" name="demo_mode" <?= setting('demo_mode') === '1' ? 'checked' : '' ?>> <?= th('Demo mode for local testing. OTP is 123456.') ?></label>
        <p><button class="btn secondary" type="submit"><?= th('Save demo mode') ?></button></p>
    </form>
</section>
<?php dash_end(); ?>
