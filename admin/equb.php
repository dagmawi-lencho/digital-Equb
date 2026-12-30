<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$id = resolve_equb_id($_GET['id'] ?? '');
$stmt = db()->prepare('SELECT * FROM equbs WHERE id = ?');
$stmt->execute([$id]);
$equb = $stmt->fetch();
if (!$equb) {
    flash_set('error', t('Equb not found.'));
    redirect('equbs.php');
}

$readonly = in_array($equb['status'], ['completed', 'canceled'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'admin_ceremony_seen' || $action === 'admin_ceremony_pay') {
            mark_admin_ceremony_seen((int) ($_POST['draw_id'] ?? 0));
            redirect('equb.php?id=' . rawurlencode(equb_public_id($equb)) . ($action === 'admin_ceremony_pay' ? '#payout' : ''));
        } elseif ($action === 'update' && !$readonly) {
            $frequency = trim((string) ($_POST['contribution_frequency'] ?? ''));
            $startDate = trim((string) ($_POST['start_date'] ?? ''));
            $payoutDate = trim((string) ($_POST['payout_date'] ?? ''));
            if ($payoutDate === '') {
                $payoutDate = $startDate;
            }
            $membersCount = (int) $equb['total_members'];
            $endDate = equb_end_date($startDate, $frequency, $membersCount);
            $lateType = ($_POST['late_fee_type'] ?? '') === 'percent' ? 'percent' : 'fixed';
            $commissionType = ($_POST['commission_type'] ?? '') === 'percent' ? 'percent' : 'fixed';
            if (!isset(equb_frequencies()[$frequency]) || $startDate === '' || !$endDate) {
                throw new RuntimeException(t('Start date and a valid contribution frequency are required.'));
            }
            $imagePath = (string) ($equb['image_path'] ?? '');
            $uploaded = website_upload('image', 'equb-' . $id);
            if ($uploaded) {
                $imagePath = $uploaded;
            }
            db()->prepare('UPDATE equbs SET name = ?, description = ?, image_path = ?, is_public = ?, contribution_frequency = ?, start_date = ?, end_date = ?, payment_deadline = ?, payout_frequency = ?, payout_date = ?, late_fee_type = ?, late_fee_value = ?, commission_type = ?, commission_value = ?, updated_at = ? WHERE id = ?')
                ->execute([
                    trim((string) ($_POST['name'] ?? '')),
                    trim((string) ($_POST['description'] ?? '')),
                    $imagePath,
                    !empty($_POST['is_public']) ? 1 : 0,
                    $frequency,
                    $startDate,
                    $endDate,
                    $startDate,
                    $frequency,
                    $payoutDate,
                    $lateType,
                    fee_value_to_store($lateType, (string) ($_POST['late_fee_value'] ?? '0')),
                    $commissionType,
                    fee_value_to_store($commissionType, (string) ($_POST['commission_value'] ?? '0')),
                    date('c'),
                    $id,
                ]);
            audit_log('equb_updated', 'equb', $id, 'Configuration updated');
            flash_set('success', t('Equb settings updated. End date was regenerated from the start date.'));
        } elseif ($action === 'activate') {
            $count = equb_member_count($id);
            if ($count < (int) $equb['total_members']) {
                throw new RuntimeException(t('This Equb needs all {count} members before activation. Open it with the joined members if you want to start now.', ['count' => (int) $equb['total_members']]));
            }
            equb_activate_circle($equb);
            flash_set('success', t('Equb activated.'));
        } elseif ($action === 'open_joined') {
            equb_open_with_joined_members($equb);
            flash_set('success', t('Equb opened with the joined members. Member count and calculations now use the joined total.'));
        } elseif ($action === 'pause') {
            $reason = trim((string) ($_POST['reason'] ?? 'Paused by admin'));
            db()->prepare("UPDATE equbs SET status = 'inactive', inactive_reason = ?, updated_at = ? WHERE id = ?")->execute([$reason, date('c'), $id]);
            audit_log('equb_paused', 'equb', $id, $reason);
            flash_set('success', t('Equb paused.'));
        } elseif ($action === 'cancel') {
            $reason = trim((string) ($_POST['reason'] ?? ''));
            if ($reason === '') {
                throw new RuntimeException(t('A cancellation reason is required.'));
            }
            db()->prepare("UPDATE equbs SET status = 'canceled', cancel_reason = ?, canceled_at = ?, canceled_by = ?, updated_at = ? WHERE id = ?")
                ->execute([$reason, date('c'), 'admin:' . (int) $_SESSION['admin_id'], date('c'), $id]);
            audit_log('equb_canceled', 'equb', $id, $reason);
            sms_notify_equb_canceled($equb);
            flash_set('success', t('Equb canceled. Review refunds and outstanding obligations separately.'));
        } elseif ($action === 'complete') {
            db()->prepare("UPDATE equbs SET status = 'completed', completed_at = ?, updated_at = ? WHERE id = ?")->execute([date('c'), date('c'), $id]);
            audit_log('equb_completed', 'equb', $id, 'Equb marked completed');
            flash_set('success', t('Equb marked completed and is now read-only.'));
        } elseif ($action === 'add_member') {
            $memberId = (int) ($_POST['member_id'] ?? 0);
            $memberStmt = db()->prepare('SELECT * FROM members WHERE id = ? AND deleted_at IS NULL AND status = ?');
            $memberStmt->execute([$memberId, 'active']);
            $member = $memberStmt->fetch();
            if (!$member) {
                throw new RuntimeException(t('Select an active member.'));
            }
            if (!member_payout_account($member)) {
                throw new RuntimeException(t('Save a CBE or Telebirr payout account before joining an Equb.'));
            }
            join_equb_member($equb, $memberId, 'manual', '', 'pending');
            audit_log('equb_member_added', 'equb', $id, 'Member ' . $memberId . ' joined; first contribution is due now');
            flash_set('success', t('Member added. The first contribution is due on joining and was recorded as pending.'));
        } elseif ($action === 'record_contribution') {
            $memberId = (int) ($_POST['member_id'] ?? 0);
            $joinedAt = (string) query_value('SELECT joined_at FROM equb_members WHERE equb_id = ? AND member_id = ?', [$id, $memberId]);
            if ($joinedAt === '') {
                throw new RuntimeException(t('That member is not in this Equb.'));
            }
            apply_late_fee_if_needed($equb, $memberId, $joinedAt);
            $pendingJoin = query_value(
                "SELECT id FROM transactions WHERE equb_id = ? AND member_id = ? AND type = 'contribution' AND status = 'pending' AND notes = 'First contribution due on joining'",
                [$id, $memberId]
            );
            if ($pendingJoin) {
                db()->prepare('UPDATE transactions SET payment_method = ?, reference_no = ?, updated_at = ? WHERE id = ?')->execute([
                    trim((string) ($_POST['payment_method'] ?? 'manual')),
                    trim((string) ($_POST['reference_no'] ?? '')),
                    date('c'),
                    (int) $pendingJoin,
                ]);
                transition_transaction((int) $pendingJoin, 'successful', 'First contribution confirmed by admin');
            } else {
                create_transaction([
                    'member_id' => $memberId,
                    'equb_id' => $id,
                    'type' => 'contribution',
                    'amount' => (int) $equb['contribution_amount'],
                    'payment_method' => trim((string) ($_POST['payment_method'] ?? 'manual')),
                    'reference_no' => trim((string) ($_POST['reference_no'] ?? '')),
                    'status' => 'successful',
                    'notes' => 'Recorded by admin',
                    'idempotency_key' => 'contrib-' . $id . '-' . $memberId . '-' . date('Y-m-d'),
                ]);
            }
            sms_notify_contribution($equb, $memberId);
            flash_set('success', t('Contribution recorded.'));
        } elseif ($action === 'draw_winner') {
            $winner = equb_draw_winner($equb);
            flash_set('success', t('{name} was drawn for this Equb. SMS was sent to the members.', ['name' => $winner['full_name']]));
        } elseif ($action === 'record_payout') {
            if (empty($_POST['confirm_payout'])) {
                throw new RuntimeException(t('Confirm the payout before recording it.'));
            }
            equb_record_payout(
                $equb,
                (int) ($_POST['member_id'] ?? 0),
                money_to_minor((string) ($_POST['amount'] ?? '0')),
                trim((string) ($_POST['payment_method'] ?? 'manual')),
                trim((string) ($_POST['reference_no'] ?? ''))
            );
            flash_set('success', t('Payout recorded after confirmation.'));
        } elseif ($action === 'pay_now') {
            equb_pay_drawn_winner($equb, (int) ($_POST['draw_id'] ?? 0), (string) ($_POST['reference_no'] ?? ''));
            mark_admin_ceremony_seen((int) ($_POST['draw_id'] ?? 0));
            flash_set('success', t('Successfully paid.'));
        }
    } catch (Throwable $e) {
        flash_set('error', t($e->getMessage()));
    }
    redirect('equb.php?id=' . rawurlencode(equb_public_id($equb)));
}

$members = db()->prepare("SELECT m.*, em.joined_at, em.status AS membership_status FROM equb_members em JOIN members m ON m.id = em.member_id WHERE em.equb_id = ? AND em.status != 'left' AND m.deleted_at IS NULL ORDER BY em.id");
$members->execute([$id]);
$members = $members->fetchAll();
$txns = db()->prepare('SELECT t.*, m.full_name FROM transactions t LEFT JOIN members m ON m.id = t.member_id WHERE t.equb_id = ? ORDER BY t.id DESC');
$txns->execute([$id]);
$txns = $txns->fetchAll();
$availableMembers = db()->query("SELECT id, full_name, payout_method, payout_account, payout_holder FROM members WHERE status = 'active' AND deleted_at IS NULL ORDER BY full_name")->fetchAll();
$collected = equb_collected($id);
$paidOut = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE equb_id = ? AND type = 'payout' AND status = 'successful'", [$id]);
$pending = array_filter($txns, fn($txn) => in_array($txn['status'], ['pending', 'processing'], true) && $txn['type'] === 'contribution');
$logs = db()->prepare("SELECT * FROM audit_logs WHERE entity_type = 'equb' AND entity_id = ? ORDER BY id DESC LIMIT 20");
$logs->execute([$id]);
$logs = $logs->fetchAll();
$draws = equb_draws_for($id);
$drawCandidates = equb_draw_candidates($id);
$unpaidDraw = equb_latest_unpaid_draw($id);
$ceremonyDraw = admin_ceremony_draw();
if ($ceremonyDraw && (int) $ceremonyDraw['equb_id'] !== $id) {
    $ceremonyDraw = $unpaidDraw && (int) ($_SESSION['admin_ceremony_seen_draw_id'] ?? 0) !== (int) $unpaidDraw['id'] ? $unpaidDraw : null;
}
$joinedCount = count($members);
$canOpenJoined = !$readonly && $joinedCount >= 2 && $joinedCount < (int) $equb['total_members'];
$drawOpen = equb_payout_draw_open($equb, count($draws));
$nextPayout = equb_next_payout_date($equb, count($draws));
$unpaidAccount = $unpaidDraw ? member_payout_account($unpaidDraw) : null;
$pot = (int) $equb['contribution_amount'] * max(1, $joinedCount);
$commission = fee_calculate($pot, $equb['commission_type'] ?? 'fixed', (int) ($equb['commission_value'] ?? 0));
$payoutAmount = max(0, $pot - $commission);
$payoutSuccess = $_SESSION['payout_success'] ?? null;
unset($_SESSION['payout_success']);
$joinedIds = array_map(static fn(array $row): int => (int) $row['id'], $members);
$slotsLeft = max(0, (int) $equb['total_members'] - $joinedCount);
$missingRound = equb_missing_round_members($equb);
$payoutBlock = $unpaidDraw ? equb_payout_block_reason($equb) : '';
$availableFunds = equb_available_funds($id);

dash_start($equb['name'], 'admin', 'equb.php');
?>
<?php if ($ceremonyDraw): ?>
    <?= admin_payout_ceremony_html($ceremonyDraw) ?>
<?php endif; ?>
<?php if ($payoutSuccess): ?>
<div class="pay-success" data-pay-success>
    <div class="pay-success-card" role="dialog" aria-modal="true" aria-labelledby="paySuccessTitle">
        <p class="ceremony-kicker"><?= th('Payout complete') ?></p>
        <h2 id="paySuccessTitle"><?= th('Successfully paid') ?></h2>
        <p><?= h(t('{name} was paid {amount}.', ['name' => (string) $payoutSuccess['name'], 'amount' => money_format_minor((int) $payoutSuccess['amount'])])) ?></p>
        <p class="muted"><?= th('Receipt') ?> · <?= h((string) $payoutSuccess['reference']) ?></p>
        <p class="muted"><?= !empty($payoutSuccess['complete']) ? th('Every member in this Equb has already been drawn.') : h(t('This payout is paid. The spinner stays closed until the next draw date ({date}).', ['date' => ui_date((string) ($payoutSuccess['next_draw'] ?? ''))])) ?></p>
        <button class="btn" type="button" data-close-pay-success><?= th('Close') ?></button>
    </div>
</div>
<?php endif; ?>
<section class="equb-hero">
    <div>
        <p class="ceremony-kicker"><?= th('Equb detail') ?></p>
        <h1><?= h($equb['name']) ?></h1>
        <p class="muted"><?= th('Equb ID') ?> <?= h(equb_public_id($equb)) ?> · <span class="badge <?= h($equb['status']) ?>"><?= h(t_status($equb['status'])) ?></span></p>
    </div>
    <div class="equb-hero-stats">
        <div><span><?= th('Members') ?></span><strong><?= $joinedCount ?> / <?= (int) $equb['total_members'] ?></strong></div>
        <div><span><?= th('Collected') ?></span><strong><?= h(money_format_minor($collected)) ?></strong></div>
        <div><span><?= th('Paid out') ?></span><strong><?= h(money_format_minor($paidOut)) ?></strong></div>
        <div><span><?= th('Next draw') ?></span><strong><?php
            if ($unpaidDraw) {
                echo th('Pay winner first');
            } elseif ($draws && !$drawCandidates) {
                echo th('All drawn');
            } else {
                echo h(ui_date($nextPayout));
            }
        ?></strong></div>
    </div>
</section>
<nav class="equb-tabs" aria-label="<?= th('Equb sections') ?>">
    <a href="#edit"><?= th('Edit') ?></a>
    <a href="#spin"><?= th('Spin') ?></a>
    <a href="#payout"><?= th('Payout') ?></a>
    <a href="#participants"><?= th('Participants') ?></a>
</nav>
<section class="equb-section form-card" id="edit">
    <div class="equb-section-head">
        <div>
            <p class="ceremony-kicker"><?= th('Edit') ?></p>
            <h2><?= th('Equb settings') ?></h2>
        </div>
        <a class="btn secondary btn-sm" href="export.php?type=equb&id=<?= h(equb_public_id($equb)) ?>"><?= th('Export report') ?></a>
    </div>
    <dl class="dl-grid equb-mini-grid">
        <div><dt><?= th('Contribution') ?></dt><dd><?= h(money_format_minor((int) $equb['contribution_amount'])) ?> / <?= h(equb_frequency_label($equb['contribution_frequency'])) ?></dd></div>
        <div><dt><?= th('Start / End') ?></dt><dd><?= h(ui_date($equb['start_date'])) ?> → <?= h(ui_date($equb['end_date'])) ?></dd></div>
        <div><dt><?= th('First payout date') ?></dt><dd><?= h(ui_date(equb_first_payout_date($equb))) ?></dd></div>
        <div><dt><?= th('Admin commission') ?></dt><dd><?= h(fee_label($equb['commission_type'] ?? 'fixed', (int) ($equb['commission_value'] ?? 0))) ?></dd></div>
    </dl>
    <?php if (!empty($equb['opened_with_joined'])): ?><p class="muted"><?= h(t('This Equb was opened with {count} joined members. Calculations use that total.', ['count' => (int) $equb['total_members']])) ?></p><?php endif; ?>
    <?php if ($equb['status'] === 'inactive'): ?><p class="muted"><?= th('Inactivity reason') ?>: <?= h($equb['inactive_reason'] ?: '—') ?></p><?php endif; ?>
    <?php if ($equb['status'] === 'canceled'): ?>
        <p class="muted"><?= th('Cancellation reason') ?>: <?= h($equb['cancel_reason']) ?></p>
        <p class="muted"><?= th('Review outstanding refunds. Cancellation does not settle obligations automatically.') ?></p>
    <?php endif; ?>
    <?php if (!$readonly): ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <div class="form-grid">
            <div class="field"><label><?= th('Name') ?></label><input name="name" value="<?= h($equb['name']) ?>" required></div>
            <div class="field full"><label><?= th('Public description') ?></label><textarea name="description"><?= h($equb['description'] ?? '') ?></textarea></div>
            <div class="field"><label><?= th('Public image') ?></label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"><?php if (!empty($equb['image_path'])): ?><img class="preview-thumb" src="../equb-image.php?id=<?= h(equb_public_id($equb)) ?>" alt=""><?php endif; ?></div>
            <label class="check"><input type="checkbox" name="is_public" <?= ((int) ($equb['is_public'] ?? 1) === 1) ? 'checked' : '' ?>> <?= th('Show this Equb on the public landing page') ?></label>
            <div class="field"><label><?= th('Contribution frequency') ?></label>
                <select name="contribution_frequency" id="contributionFrequency" required>
                    <?php foreach (equb_frequencies() as $value => $label): ?>
                        <option value="<?= h($value) ?>" <?= $equb['contribution_frequency'] === $value ? 'selected' : '' ?>><?= h(t($label)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label><?= th('Payout frequency') ?></label><input id="payoutFrequencyPreview" value="<?= h(equb_frequency_label($equb['contribution_frequency'])) ?>" readonly></div>
            <div class="field"><label><?= th('Start date') ?></label><input type="date" name="start_date" id="startDate" value="<?= h($equb['start_date']) ?>" required></div>
            <div class="field"><label><?= th('End date') ?></label><input type="date" id="endDatePreview" value="<?= h($equb['end_date']) ?>" readonly></div>
            <div class="field"><label><?= th('First payout date') ?></label><input type="date" name="payout_date" id="payoutDate" value="<?= h(equb_first_payout_date($equb)) ?>"></div>
            <input type="hidden" id="totalMembers" value="<?= (int) $equb['total_members'] ?>">
            <div class="field"><label><?= th('First payment') ?></label><input value="<?= th('Due when the member joins') ?>" readonly></div>
            <div class="field"><label><?= th('Late paying penalty type') ?></label>
                <select name="late_fee_type">
                    <option value="fixed" <?= ($equb['late_fee_type'] ?? '') !== 'percent' ? 'selected' : '' ?>><?= th('Fixed') ?></option>
                    <option value="percent" <?= ($equb['late_fee_type'] ?? '') === 'percent' ? 'selected' : '' ?>>%</option>
                </select>
            </div>
            <div class="field"><label><?= th('Late paying penalty fee') ?></label><input name="late_fee_value" value="<?= h(number_format(((int) ($equb['late_fee_value'] ?? 0)) / 100, 2, '.', '')) ?>"></div>
            <div class="field"><label><?= th('Admin commission type') ?></label>
                <select name="commission_type">
                    <option value="fixed" <?= ($equb['commission_type'] ?? '') !== 'percent' ? 'selected' : '' ?>><?= th('Fixed') ?></option>
                    <option value="percent" <?= ($equb['commission_type'] ?? '') === 'percent' ? 'selected' : '' ?>>%</option>
                </select>
            </div>
            <div class="field"><label><?= th('Admin commission from Equb') ?></label><input name="commission_value" value="<?= h(number_format(((int) ($equb['commission_value'] ?? 0)) / 100, 2, '.', '')) ?>"></div>
        </div>
        <p><button class="btn" type="submit"><?= th('Save settings') ?></button></p>
    </form>
    <div class="equb-lifecycle">
        <?php if (in_array($equb['status'], ['upcoming', 'inactive'], true)): ?>
            <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="activate"><button class="btn" type="submit"><?= th('Activate Equb') ?></button></form>
        <?php endif; ?>
        <?php if ($canOpenJoined): ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="open_joined">
                <button class="btn" type="submit" data-confirm="<?= h(t('Open this Equb with the {count} joined members? The circle will become {count}/{count} and calculations will use those members.', ['count' => $joinedCount])) ?>"><?= h(t('Open with joined members')) ?></button>
            </form>
            <p class="muted"><?= h(t('{joined} of {total} members have joined. You can keep waiting, or open the Equb with the joined members only.', ['joined' => $joinedCount, 'total' => (int) $equb['total_members']])) ?></p>
        <?php endif; ?>
        <details class="equb-more">
            <summary><?= th('Pause, complete, or cancel') ?></summary>
            <div class="equb-more-body">
                <?php if ($equb['status'] === 'active'): ?>
                    <form method="post" class="equb-inline-form"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="pause"><input name="reason" placeholder="<?= th('Pause reason') ?>"><button class="btn secondary" type="submit"><?= th('Pause Equb') ?></button></form>
                    <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="complete"><button class="btn secondary" type="submit" data-confirm="<?= th('Mark this Equb completed? It will become read-only.') ?>"><?= th('Mark completed') ?></button></form>
                <?php endif; ?>
                <form method="post" class="equb-inline-form"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="cancel"><input name="reason" placeholder="<?= th('Cancellation reason') ?>" required><button class="btn danger" type="submit" data-confirm="<?= th('Cancel this Equb? Financial obligations still need review.') ?>"><?= th('Cancel Equb') ?></button></form>
            </div>
        </details>
    </div>
    <?php endif; ?>
</section>

<?= equb_draw_spinner_html($equb, $drawCandidates, $draws, !$readonly && $equb['status'] === 'active') ?>
<section class="equb-section panel">
    <h2><?= th('Draw history') ?></h2>
    <?php if (!$draws): ?><p class="empty"><?= th('No winner has been drawn yet.') ?></p><?php endif; ?>
    <div class="draw-history">
    <?php foreach ($draws as $draw): ?>
        <article class="draw-history-card">
            <strong><?= h($draw['full_name']) ?></strong>
            <span class="muted"><?= th('drawn') ?> <?= h(ui_date((string) $draw['drawn_at'])) ?></span>
            <span class="badge <?= equb_draw_is_paid($draw) ? 'successful' : 'pending' ?>"><?= equb_draw_is_paid($draw) ? th('Paid') : th('Waiting for payout') ?></span>
        </article>
    <?php endforeach; ?>
    </div>
</section>

<section class="equb-section payout-board" id="payout">
    <div class="equb-section-head">
        <div>
            <p class="ceremony-kicker"><?= th('Payout') ?></p>
            <h2><?= $unpaidDraw ? th('Pay the drawn winner') : th('No payout waiting') ?></h2>
        </div>
        <?php if ($unpaidDraw): ?><span class="badge pending"><?= th('Waiting for payout') ?></span><?php endif; ?>
    </div>
    <?php if ($unpaidDraw): ?>
        <div class="payout-winner">
            <div>
                <span class="muted"><?= th('Drawn winner') ?></span>
                <strong><?= h($unpaidDraw['full_name']) ?></strong>
            </div>
            <div>
                <span class="muted"><?= th('Amount to pay') ?></span>
                <strong><?= h(money_format_minor($payoutAmount)) ?></strong>
            </div>
        </div>
        <?php if ($unpaidAccount): ?>
            <div class="payout-account">
                <span class="muted"><?= th('Payout account') ?></span>
                <strong><?= h(payout_methods()[$unpaidAccount['method']]) ?></strong>
                <p><?= h($unpaidAccount['account']) ?></p>
                <p class="muted"><?= h($unpaidAccount['holder']) ?></p>
            </div>
        <?php else: ?>
            <p class="payout-wait"><?= th('Waiting for the winner to save a payout account.') ?></p>
        <?php endif; ?>
        <?php if ($payoutBlock !== ''): ?>
            <div class="payout-wait">
                <strong><?= th('This round is not fully collected yet.') ?></strong>
                <p><?= h($payoutBlock) ?></p>
                <?php if ($availableFunds < $pot): ?>
                    <p><?= h(t('Available {available}. This payout needs {needed}.', ['available' => money_format_minor($availableFunds), 'needed' => money_format_minor($pot)])) ?></p>
                <?php endif; ?>
            </div>
        <?php elseif ($unpaidAccount && !$readonly): ?>
            <form method="post" class="payout-pay-form">
                <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                <input type="hidden" name="action" value="pay_now">
                <input type="hidden" name="draw_id" value="<?= (int) $unpaidDraw['id'] ?>">
                <label><?= th('Paid receipt reference number') ?>
                    <input name="reference_no" required placeholder="<?= th('Enter the receipt or transaction number after you pay') ?>">
                </label>
                <button class="btn" type="submit" data-confirm="<?= th('Pay this winner now? This records the payout to the saved account.') ?>"><?= th('Pay') ?></button>
            </form>
        <?php endif; ?>
        <p class="muted"><?= th('The spinner stays closed until this payout is paid.') ?></p>
    <?php elseif ($draws && !$drawCandidates): ?>
        <p><?= th('Every member in this Equb has already been drawn.') ?></p>
    <?php elseif ($drawOpen): ?>
        <p><?= th('Spin first. After a winner is drawn, pay that member here.') ?></p>
    <?php else: ?>
        <p><?= h(t('This payout is paid. The spinner stays closed until the next draw date ({date}).', ['date' => ui_date($nextPayout)])) ?></p>
    <?php endif; ?>
</section>

<section class="equb-section panel" id="participants">
    <div class="equb-section-head">
        <div>
            <p class="ceremony-kicker"><?= th('Participants') ?></p>
            <h2><?= h(t('{count} of {total} members', ['count' => $joinedCount, 'total' => (int) $equb['total_members']])) ?></h2>
        </div>
    </div>
    <?php if (!$readonly && $slotsLeft > 0): ?>
    <form method="post" class="filters">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="add_member">
        <select name="member_id" required>
            <option value=""><?= th('Select member') ?></option>
            <?php foreach ($availableMembers as $row): ?>
                <?php if (!in_array((int) $row['id'], $joinedIds, true) && member_payout_account($row)): ?>
                    <option value="<?= (int) $row['id'] ?>"><?= h($row['full_name']) ?></option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
        <button class="btn" type="submit"><?= th('Add member') ?></button>
    </form>
    <?php elseif (!$readonly): ?>
        <p class="muted"><?= th('This Equb is full. New members cannot be added.') ?></p>
    <?php endif; ?>
    <?php if (!$readonly && $missingRound): ?>
    <form method="post" class="filters">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="record_contribution">
        <select name="member_id" required>
            <option value=""><?= th('Contribution member') ?></option>
            <?php foreach ($missingRound as $row): ?><option value="<?= (int) $row['id'] ?>"><?= h($row['full_name']) ?></option><?php endforeach; ?>
        </select>
        <input name="payment_method" placeholder="<?= th('Payment method') ?>">
        <input name="reference_no" placeholder="<?= th('Reference number') ?>">
        <button class="btn secondary" type="submit"><?= th('Record contribution') ?></button>
    </form>
    <?php endif; ?>
    <?php if (!$members): ?><p class="empty"><?= th('No participants yet.') ?></p><?php endif; ?>
    <div class="participant-grid">
    <?php foreach ($members as $row): ?>
        <?php
            $rowAccount = member_payout_account($row);
            $rowDraw = null;
            foreach ($draws as $draw) {
                if ((int) $draw['member_id'] === (int) $row['id']) {
                    $rowDraw = $draw;
                    break;
                }
            }
        ?>
        <article class="participant-card">
            <strong><?= h($row['full_name']) ?></strong>
            <span class="muted"><?= th('joined') ?> <?= h(ui_date((string) $row['joined_at'])) ?></span>
            <span><?= $rowAccount ? h(payout_methods()[$rowAccount['method']]) : th('No payout account saved yet.') ?></span>
            <?php if ($rowDraw): ?>
                <span class="badge <?= equb_draw_is_paid($rowDraw) ? 'successful' : 'pending' ?>"><?= equb_draw_is_paid($rowDraw) ? th('Paid') : th('Drawn') ?></span>
            <?php else: ?>
                <span class="badge upcoming"><?= th('Waiting for draw') ?></span>
            <?php endif; ?>
            <?php if (member_paid_contribution_count($id, (int) $row['id']) < equb_round_contribution_needed($id)): ?>
                <span class="badge pending"><?= th('Contribution due') ?></span>
            <?php endif; ?>
            <a class="btn secondary btn-sm" href="member.php?id=<?= h(member_public_id($row)) ?>"><?= th('View') ?></a>
        </article>
    <?php endforeach; ?>
    </div>
</section>
<section class="panel">
    <h2><?= th('Payment, contribution, and payout history') ?></h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th><?= th('ID') ?></th><th><?= th('Member') ?></th><th><?= th('Type') ?></th><th><?= th('Amount') ?></th><th><?= th('Status') ?></th><th><?= th('Date') ?></th></tr></thead>
            <tbody>
            <?php if (!$txns): ?><tr><td colspan="6" class="empty"><?= th('No financial activity yet.') ?></td></tr><?php endif; ?>
            <?php foreach ($txns as $txn): ?>
                <tr>
                    <td><a class="btn secondary btn-sm" href="transaction.php?id=<?= h(txn_public_id($txn)) ?>"><?= h($txn['txn_code']) ?></a></td>
                    <td><?= h($txn['full_name'] ?: '—') ?></td>
                    <td><?= h(t_status($txn['type'])) ?></td>
                    <td><?= h(money_format_minor((int) $txn['amount'])) ?></td>
                    <td><span class="badge <?= h($txn['status']) ?>"><?= h(t_status($txn['status'])) ?></span></td>
                    <td><?= h(ui_date((string) $txn['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="muted"><?= h(t('Pending contributions: {count}. Missed contributions are those still unpaid after the payment deadline.', ['count' => count($pending)])) ?></p>
</section>
<?php dash_end(); ?>
