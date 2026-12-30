<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$member = require_member();
$status = $_GET['status'] ?? 'joined';
if (!in_array($status, ['active', 'joined', 'completed', 'canceled'], true)) {
    $status = 'joined';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $equbId = (int) ($_POST['equb_id'] ?? 0);
    $equbStmt = db()->prepare("SELECT * FROM equbs WHERE id = ? AND status IN ('upcoming','active')");
    $equbStmt->execute([$equbId]);
    $equb = $equbStmt->fetch();
    $method = trim((string) ($_POST['payment_method'] ?? ''));
    $reference = trim((string) ($_POST['reference_no'] ?? ''));
    $suffix = trim((string) ($_POST['account_suffix'] ?? ''));
    if (!$equb) {
        flash_set('error', t('That Equb is not open for joining.'));
    } elseif (!member_payout_account($member)) {
        flash_set('error', t('Save a CBE or Telebirr payout account before joining an Equb.'));
        redirect('payout-account.php?next=join&equb=' . rawurlencode(equb_public_id($equbId)));
    } elseif (!join_agreement_accepted()) {
        remember_join_modal($equbId, 'Read and accept the Equb agreement before joining.');
        flash_set('error', t('Read and accept the Equb agreement before joining.'));
    } elseif ($method === '' || $reference === '') {
        remember_join_modal($equbId, 'Pay the first contribution with Telebirr or CBE, then enter the receipt number.');
        flash_set('error', t('Pay the first contribution with Telebirr or CBE, then enter the receipt number.'));
    } else {
        try {
            join_equb_with_verified_payment($equb, (int) $member['id'], $method, $reference, $suffix);
            flash_set('success', t('Payment verified. You joined {name} and the first contribution is recorded.', ['name' => $equb['name']]));
        } catch (Throwable $e) {
            remember_join_modal($equbId, $e->getMessage());
            flash_set('error', t($e->getMessage()));
        }
    }
    redirect('equbs.php?status=joined');
}

$params = [(int) $member['id']];
$where = 'em.member_id = ?';
if ($status !== 'joined') {
    $where .= ' AND e.status = ?';
    $params[] = $status;
}
$stmt = db()->prepare("SELECT e.*, em.joined_at, em.status AS membership_status FROM equb_members em JOIN equbs e ON e.id = em.equb_id WHERE $where ORDER BY em.id DESC");
$stmt->execute($params);
$rows = $stmt->fetchAll();
$open = db()->query("SELECT * FROM equbs WHERE status IN ('upcoming','active') ORDER BY id DESC")->fetchAll();
$titles = ['active' => t('Active Equbs'), 'joined' => t('Joined Equbs'), 'completed' => t('Completed Equbs'), 'canceled' => t('Canceled Equbs')];

dash_start($titles[$status], 'user', 'equbs.php');
?>
<div class="page-head">
    <div>
        <h1><?= h($titles[$status]) ?></h1>
        <p class="muted"><?= th('Your joined circles and open Equbs you can still enter.') ?></p>
    </div>
    <a class="btn secondary" href="index.php"><?= th('Back to overview') ?></a>
</div>
<?php if (!$rows): ?>
    <div class="empty-card"><?= th('No Equbs in this list.') ?></div>
<?php else: ?>
    <div class="equb-grid">
        <?php foreach ($rows as $equb): ?>
            <?php
            $count = equb_member_count((int) $equb['id']);
            $fill = equb_fill_percent((int) $equb['id'], (int) $equb['total_members']);
            ?>
            <article class="equb-card">
                <div class="equb-card-top">
                    <span class="badge <?= h($equb['status']) ?>"><?= h(t_status($equb['status'])) ?></span>
                    <span class="muted"><?= h(equb_frequency_label($equb['contribution_frequency'])) ?></span>
                </div>
                <h3><?= h($equb['name']) ?></h3>
                <p class="equb-amount"><?= h(money_format_minor((int) $equb['contribution_amount'])) ?><span><?= th('Contribution amount') ?></span></p>
                <div class="progress-track"><span style="width: <?= $fill ?>%"></span></div>
                <div class="equb-meta">
                    <div><span><?= th('Members') ?></span><strong><?= $count ?> / <?= (int) $equb['total_members'] ?></strong></div>
                    <div><span><?= th('Joined') ?></span><strong><?= h(ui_date($equb['joined_at'])) ?></strong></div>
                </div>
                <?php
                $dueState = member_contribution_due_state($equb, (int) $member['id'], (string) $equb['joined_at']);
                if (!empty($dueState['payable'])):
                ?>
                    <button class="btn" type="button" data-open-join="pay-modal-<?= (int) $equb['id'] ?>"><?= th('Pay contribution') ?></button>
                <?php endif; ?>
                <a class="btn<?= !empty($dueState['payable']) ? ' secondary' : '' ?>" href="equb.php?id=<?= h(equb_public_id($equb)) ?>"><?= th('Open Equb') ?></a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if ($status === 'joined' || $status === 'active'): ?>
<div class="section-title">
    <div>
        <h2><?= th('Open Equbs') ?></h2>
        <p class="muted"><?= th('Join by paying the first contribution now.') ?></p>
    </div>
</div>
<?php
$joinable = [];
foreach ($open as $equb) {
    $already = (int) query_value('SELECT COUNT(*) FROM equb_members WHERE equb_id = ? AND member_id = ?', [(int) $equb['id'], (int) $member['id']]);
    if (!$already) {
        $joinable[] = $equb;
    }
}
?>
<?php if (!$joinable): ?><div class="empty-card"><?= th('No new Equbs to join right now.') ?></div><?php endif; ?>
<div class="equb-grid">
    <?php foreach ($joinable as $equb): ?>
        <?php
        $count = equb_member_count((int) $equb['id']);
        $fill = equb_fill_percent((int) $equb['id'], (int) $equb['total_members']);
        $full = $count >= (int) $equb['total_members'];
        ?>
        <article class="equb-card">
            <div class="equb-card-top">
                <span class="badge <?= h($equb['status']) ?>"><?= h(t_status($equb['status'])) ?></span>
                <span class="muted"><?= h(equb_frequency_label($equb['contribution_frequency'])) ?></span>
            </div>
            <h3><?= h($equb['name']) ?></h3>
            <p class="equb-amount"><?= h(money_format_minor((int) $equb['contribution_amount'])) ?><span><?= th('First payment due on join') ?></span></p>
            <div class="progress-track"><span style="width: <?= $fill ?>%"></span></div>
            <div class="equb-meta">
                <div><span><?= th('Members') ?></span><strong><?= $count ?> / <?= (int) $equb['total_members'] ?></strong></div>
                <div><span><?= th('Starts') ?></span><strong><?= h(ui_date($equb['start_date'])) ?></strong></div>
            </div>
            <?php if ($full): ?>
                <button class="btn secondary" type="button" disabled><?= th('Circle is full') ?></button>
            <?php else: ?>
                <?php render_join_open_button($equb); ?>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
<?php
$reopenJoin = take_join_modal_reopen();
$reopenError = take_join_modal_error();
if (member_payout_account($member)) {
    foreach ($joinable as $equb) {
        if (equb_member_count((int) $equb['id']) < (int) $equb['total_members']) {
            $open = $reopenJoin === (int) $equb['id'];
            render_join_payment_modal($equb, $open, $open ? $reopenError : '');
        }
    }
}
?>
<?php endif; ?>
<?php dash_end(); ?>
