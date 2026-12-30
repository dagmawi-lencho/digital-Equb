<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$error = '';
$frequencies = equb_frequencies();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $name = trim((string) ($_POST['name'] ?? ''));
    $amount = money_to_minor((string) ($_POST['contribution_amount'] ?? '0'));
    $members = (int) ($_POST['total_members'] ?? 0);
    $frequency = trim((string) ($_POST['contribution_frequency'] ?? ''));
    $startDate = trim((string) ($_POST['start_date'] ?? ''));
    $payoutDate = trim((string) ($_POST['payout_date'] ?? ''));
    if ($payoutDate === '') {
        $payoutDate = $startDate;
    }
    $status = in_array($_POST['status'] ?? '', ['upcoming', 'active', 'inactive'], true) ? $_POST['status'] : 'upcoming';
    $lateType = ($_POST['late_fee_type'] ?? '') === 'percent' ? 'percent' : 'fixed';
    $commissionType = ($_POST['commission_type'] ?? '') === 'percent' ? 'percent' : 'fixed';
    $lateValue = fee_value_to_store($lateType, (string) ($_POST['late_fee_value'] ?? '0'));
    $commissionValue = fee_value_to_store($commissionType, (string) ($_POST['commission_value'] ?? '0'));
    $endDate = equb_end_date($startDate, $frequency, $members);

    if ($name === '' || $amount <= 0 || $members < 2 || !isset($frequencies[$frequency]) || $startDate === '' || !$endDate) {
        $error = t('Name, contribution amount, frequency, start date, and at least 2 members are required.');
    } elseif ($lateType === 'percent' && $lateValue > 10000) {
        $error = t('Late penalty percentage cannot exceed 100%.');
    } elseif ($commissionType === 'percent' && $commissionValue > 10000) {
        $error = t('Admin commission percentage cannot exceed 100%.');
    } else {
        $stmt = db()->prepare('INSERT INTO equbs (equb_code, name, description, contribution_amount, contribution_frequency, total_members, start_date, end_date, payment_deadline, payout_frequency, payout_date, late_fee_type, late_fee_value, commission_type, commission_value, status, is_public, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            next_equb_code(),
            $name,
            trim((string) ($_POST['description'] ?? '')),
            $amount,
            $frequency,
            $members,
            $startDate,
            $endDate,
            $startDate,
            $frequency,
            $payoutDate,
            $lateType,
            $lateValue,
            $commissionType,
            $commissionValue,
            $status,
            !empty($_POST['is_public']) ? 1 : 0,
            date('c'),
            date('c'),
        ]);
        $id = (int) db()->lastInsertId();
        audit_log('equb_created', 'equb', $id, $name);
        flash_set('success', t('Equb created. End date was generated from the start date, frequency, and member count.'));
        redirect('equb.php?id=' . rawurlencode(equb_public_id($id)));
    }
}

dash_start(t('Create Equb'), 'admin', 'equb-create.php');
?>
<div class="page-head"><div><h1><?= th('Create Equb') ?></h1><p class="muted"><?= th('End date is generated from the start date, contribution frequency, and number of members. The first contribution is due when a member joins.') ?></p></div></div>
<?php if ($error): ?><p class="banner error"><?= h($error) ?></p><?php endif; ?>
<form method="post" class="form-card" id="equbCreateForm">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <div class="form-grid">
        <div class="field"><label><?= th('Equb Name') ?></label><input name="name" required></div>
        <div class="field full"><label><?= th('Public description') ?></label><textarea name="description" placeholder="<?= th('Shown on the landing page when this Equb is public.') ?>"></textarea></div>
        <label class="check"><input type="checkbox" name="is_public" checked> <?= th('Show this Equb on the public landing page') ?></label>
        <div class="field"><label><?= th('Contribution Amount') ?></label><input name="contribution_amount" required placeholder="1000.00"></div>
        <div class="field"><label><?= th('Contribution Frequency') ?></label>
            <select name="contribution_frequency" id="contributionFrequency" required>
                <?php foreach ($frequencies as $value => $label): ?>
                    <option value="<?= h($value) ?>" <?= $value === 'monthly' ? 'selected' : '' ?>><?= h(t($label)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field"><label><?= th('Payout Frequency') ?></label>
            <input id="payoutFrequencyPreview" value="<?= th('Same as contribution frequency') ?>" readonly>
        </div>
        <div class="field"><label><?= th('Total Number of Members') ?></label><input type="number" min="2" name="total_members" id="totalMembers" required></div>
        <div class="field"><label><?= th('Equb Start Date') ?></label><input type="date" name="start_date" id="startDate" required></div>
        <div class="field"><label><?= th('Equb End Date') ?></label><input type="date" id="endDatePreview" readonly></div>
        <div class="field"><label><?= th('First payout date') ?></label><input type="date" name="payout_date" id="payoutDate"></div>
        <div class="field"><label><?= th('First Payment') ?></label><input value="<?= th('Due when the member joins') ?>" readonly></div>
        <div class="field"><label><?= th('Late Paying Penalty Type') ?></label>
            <select name="late_fee_type">
                <option value="fixed"><?= th('Fixed') ?></option>
                <option value="percent">%</option>
            </select>
        </div>
        <div class="field"><label><?= th('Late Paying Penalty Fee') ?></label><input name="late_fee_value" placeholder="0.00 or 2.5" value="0"></div>
        <div class="field"><label><?= th('Admin Commission Type') ?></label>
            <select name="commission_type">
                <option value="fixed"><?= th('Fixed') ?></option>
                <option value="percent">%</option>
            </select>
        </div>
        <div class="field"><label><?= th('Admin Commission from Equb') ?></label><input name="commission_value" placeholder="0.00 or 2.5" value="0"></div>
        <div class="field"><label><?= th('Equb Status') ?></label>
            <select name="status">
                <option value="upcoming"><?= th('Upcoming') ?></option>
                <option value="active"><?= th('Active') ?></option>
                <option value="inactive"><?= th('Inactive') ?></option>
            </select>
        </div>
    </div>
    <p><button class="btn" type="submit"><?= th('Create Equb') ?></button></p>
</form>
<?php dash_end(); ?>
