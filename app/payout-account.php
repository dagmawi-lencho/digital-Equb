<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$member = require_member();
$id = (int) $member['id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? 'save');
    if ($action === 'celebration_seen') {
        $drawId = (int) ($_POST['draw_id'] ?? 0);
        if ($drawId > 0) {
            mark_celebration_seen($id, $drawId);
        }
        redirect('payout-account.php');
    }
    if ($action === 'claim_payout') {
        $drawId = (int) ($_POST['draw_id'] ?? 0);
        if ($drawId > 0) {
            mark_celebration_seen($id, $drawId);
        }
        if (!member_payout_account($member)) {
            flash_set('error', t('Save a CBE or Telebirr payout account before claiming.'));
            redirect('payout-account.php');
        }
        try {
            claim_equb_draw($id, $drawId);
            flash_set('success', t('Payout claimed. Admin will pay you urgently to your saved account.'));
        } catch (Throwable $e) {
            flash_set('error', t($e->getMessage()));
        }
        redirect('payout-account.php');
    }
    try {
        save_member_payout_account(
            $id,
            (string) ($_POST['payout_method'] ?? ''),
            (string) ($_POST['payout_account'] ?? ''),
            (string) ($_POST['payout_holder'] ?? '')
        );
        activity_log($id, 'payout_account', 'Payout account saved');
        $unpaid = member_unpaid_draw($id);
        if ($unpaid) {
            claim_equb_draw($id, (int) $unpaid['id']);
            mark_celebration_seen($id, (int) $unpaid['id']);
            flash_set('success', t('Payout account saved. Your claim was sent and admin will pay you urgently.'));
        } else {
            flash_set('success', t('Payout account saved. You can now join an Equb.'));
        }
        $nextEqub = resolve_equb_id($_GET['equb'] ?? $_POST['equb'] ?? '');
        if (($_GET['next'] ?? $_POST['next'] ?? '') === 'join' && $nextEqub > 0) {
            redirect('equb.php?id=' . rawurlencode(equb_public_id($nextEqub)));
        }
        redirect('payout-account.php');
    } catch (Throwable $e) {
        $error = t($e->getMessage());
    }
}

$member = current_member() ?: $member;
$account = member_payout_account($member);
$draws = member_draws($id);
$latestDraw = member_unpaid_draw($id) ?: ($draws[0] ?? null);
$unpaidDraw = member_unpaid_draw($id);
$showCeremony = $unpaidDraw && (int) ($member['celebration_seen_draw_id'] ?? 0) !== (int) $unpaidDraw['id'];
$method = (string) ($member['payout_method'] ?? '');
$accountValue = (string) ($member['payout_account'] ?? '');
$holderValue = (string) (($member['payout_holder'] ?? '') ?: $member['full_name']);

dash_start(t('Payout Account'), 'user', 'payout-account.php');
?>
<?php if ($showCeremony && $unpaidDraw): ?>
    <?= celebration_ceremony_html($member, $unpaidDraw, !$account) ?>
<?php endif; ?>
<div class="page-head">
    <div>
        <h1><?= th('Payout Account') ?></h1>
        <p class="muted"><?= th('Save the CBE or Telebirr account that should receive your Equb payout.') ?></p>
        <?php if (!$account): ?>
            <p class="muted"><?= th('Save a CBE or Telebirr payout account before joining an Equb.') ?></p>
        <?php endif; ?>
    </div>
</div>
<?php if ($latestDraw): ?>
<section class="congrats-card">
    <p class="ceremony-kicker"><?= th('Winner ceremony') ?></p>
    <h2><?= th('Congratulations') ?></h2>
    <p><?= h(winner_congrats_message($member, $latestDraw)) ?></p>
</section>
<?php endif; ?>
<?php if ($error): ?><p class="banner error" role="alert"><?= h($error) ?></p><?php endif; ?>
<section class="detail-card">
    <h2><?= th('Saved payout account') ?></h2>
    <?php if ($account): ?>
        <dl class="dl-grid">
            <div><dt><?= th('Bank or wallet') ?></dt><dd><?= h(payout_methods()[$account['method']]) ?></dd></div>
            <div><dt><?= th('Account number') ?></dt><dd><?= h($account['account']) ?></dd></div>
            <div><dt><?= th('Account holder') ?></dt><dd><?= h($account['holder']) ?></dd></div>
            <div><dt><?= th('Saved on') ?></dt><dd><?= h(ui_date($account['saved_at'])) ?></dd></div>
        </dl>
    <?php else: ?>
        <p class="empty"><?= th('No payout account saved yet.') ?></p>
    <?php endif; ?>
</section>
<form method="post" class="form-card">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <?php if (($_GET['next'] ?? '') === 'join'): ?>
        <input type="hidden" name="next" value="join">
        <input type="hidden" name="equb" value="<?= h((string) ($_GET['equb'] ?? '')) ?>">
    <?php endif; ?>
    <div class="form-grid">
        <div class="field">
            <label for="payout_method"><?= th('Bank or wallet') ?></label>
            <select id="payout_method" name="payout_method" required>
                <option value=""><?= th('Select CBE or Telebirr') ?></option>
                <?php foreach (payout_methods() as $code => $label): ?>
                    <option value="<?= h($code) ?>" <?= $method === $code ? 'selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="payout_account"><?= th('Account number') ?></label>
            <input id="payout_account" name="payout_account" value="<?= h($accountValue) ?>" required placeholder="<?= th('CBE account number or Telebirr phone') ?>">
        </div>
        <div class="field full">
            <label for="payout_holder"><?= th('Account holder') ?></label>
            <input id="payout_holder" name="payout_holder" value="<?= h($holderValue) ?>" required>
        </div>
    </div>
    <p class="muted"><?= th('Use the same name as your Fayda registration when possible.') ?></p>
    <p><button class="btn" type="submit"><?= th('Save payout account') ?></button></p>
</form>
<?php if ($draws): ?>
<section class="panel">
    <h2><?= th('Your draws') ?></h2>
    <?php foreach ($draws as $draw): ?>
        <div class="member-row">
            <strong><?= h($draw['equb_name']) ?></strong>
            <span class="muted"><?= th('Drawn') ?> <?= h(ui_date($draw['drawn_at'])) ?></span>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<?php dash_end(); ?>
