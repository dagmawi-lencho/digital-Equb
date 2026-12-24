<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM equbs WHERE id = ?');
$stmt->execute([$id]);
$equb = $stmt->fetch();
if (!$equb) {
    flash_set('error', 'Equb not found.');
    redirect('equbs.php');
}

$readonly = in_array($equb['status'], ['completed', 'canceled'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'update' && !$readonly) {
            $frequency = trim((string) ($_POST['contribution_frequency'] ?? ''));
            $startDate = trim((string) ($_POST['start_date'] ?? ''));
            $membersCount = (int) $equb['total_members'];
            $endDate = equb_end_date($startDate, $frequency, $membersCount);
            $lateType = ($_POST['late_fee_type'] ?? '') === 'percent' ? 'percent' : 'fixed';
            $commissionType = ($_POST['commission_type'] ?? '') === 'percent' ? 'percent' : 'fixed';
            if (!isset(equb_frequencies()[$frequency]) || $startDate === '' || !$endDate) {
                throw new RuntimeException('Start date and a valid contribution frequency are required.');
            }
            db()->prepare('UPDATE equbs SET name = ?, contribution_frequency = ?, start_date = ?, end_date = ?, payment_deadline = ?, payout_frequency = ?, late_fee_type = ?, late_fee_value = ?, commission_type = ?, commission_value = ?, updated_at = ? WHERE id = ?')
                ->execute([
                    trim((string) ($_POST['name'] ?? '')),
                    $frequency,
                    $startDate,
                    $endDate,
                    $startDate,
                    $frequency,
                    $lateType,
                    fee_value_to_store($lateType, (string) ($_POST['late_fee_value'] ?? '0')),
                    $commissionType,
                    fee_value_to_store($commissionType, (string) ($_POST['commission_value'] ?? '0')),
                    date('c'),
                    $id,
                ]);
            audit_log('equb_updated', 'equb', $id, 'Configuration updated');
            flash_set('success', 'Equb settings updated. End date was regenerated from the start date.');
        } elseif ($action === 'activate') {
            $count = equb_member_count($id);
            if ($count < (int) $equb['total_members']) {
                throw new RuntimeException('This Equb needs all ' . (int) $equb['total_members'] . ' members before activation.');
            }
            db()->prepare("UPDATE equbs SET status = 'active', inactive_reason = NULL, updated_at = ? WHERE id = ?")->execute([date('c'), $id]);
            audit_log('equb_activated', 'equb', $id, 'Equb activated');
            $equb['status'] = 'active';
            sms_notify_equb_activated($equb);
            flash_set('success', 'Equb activated.');
        } elseif ($action === 'pause') {
            $reason = trim((string) ($_POST['reason'] ?? 'Paused by admin'));
            db()->prepare("UPDATE equbs SET status = 'inactive', inactive_reason = ?, updated_at = ? WHERE id = ?")->execute([$reason, date('c'), $id]);
            audit_log('equb_paused', 'equb', $id, $reason);
            flash_set('success', 'Equb paused.');
        } elseif ($action === 'cancel') {
            $reason = trim((string) ($_POST['reason'] ?? ''));
            if ($reason === '') {
                throw new RuntimeException('A cancellation reason is required.');
            }
            db()->prepare("UPDATE equbs SET status = 'canceled', cancel_reason = ?, canceled_at = ?, canceled_by = ?, updated_at = ? WHERE id = ?")
                ->execute([$reason, date('c'), 'admin:' . (int) $_SESSION['admin_id'], date('c'), $id]);
            audit_log('equb_canceled', 'equb', $id, $reason);
            sms_notify_equb_canceled($equb);
            flash_set('success', 'Equb canceled. Review refunds and outstanding obligations separately.');
        } elseif ($action === 'complete') {
            db()->prepare("UPDATE equbs SET status = 'completed', completed_at = ?, updated_at = ? WHERE id = ?")->execute([date('c'), date('c'), $id]);
            audit_log('equb_completed', 'equb', $id, 'Equb marked completed');
            flash_set('success', 'Equb marked completed and is now read-only.');
        } elseif ($action === 'add_member') {
            $memberId = (int) ($_POST['member_id'] ?? 0);
            $member = query_value('SELECT id FROM members WHERE id = ? AND deleted_at IS NULL AND status = ?', [$memberId, 'active']);
            if (!$member) {
                throw new RuntimeException('Select an active member.');
            }
            join_equb_member($equb, $memberId, 'manual', '', 'pending');
            audit_log('equb_member_added', 'equb', $id, 'Member ' . $memberId . ' joined; first contribution is due now');
            flash_set('success', 'Member added. The first contribution is due on joining and was recorded as pending.');
        } elseif ($action === 'record_contribution') {
            $memberId = (int) ($_POST['member_id'] ?? 0);
            $joinedAt = (string) query_value('SELECT joined_at FROM equb_members WHERE equb_id = ? AND member_id = ?', [$id, $memberId]);
            if ($joinedAt === '') {
                throw new RuntimeException('That member is not in this Equb.');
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
            flash_set('success', 'Contribution recorded.');
        } elseif ($action === 'draw_winner') {
            $winner = equb_draw_winner($equb);
            flash_set('success', $winner['full_name'] . ' was drawn for this Equb. SMS was sent to the members.');
        } elseif ($action === 'record_payout') {
            if (empty($_POST['confirm_payout'])) {
                throw new RuntimeException('Confirm the payout before recording it.');
            }
            $memberId = (int) ($_POST['member_id'] ?? 0);
            $pot = (int) $equb['contribution_amount'] * max(1, equb_member_count($id));
            $commission = fee_calculate($pot, $equb['commission_type'] ?? 'fixed', (int) ($equb['commission_value'] ?? 0));
            $amount = money_to_minor((string) ($_POST['amount'] ?? '0'));
            if ($amount <= 0) {
                $amount = max(0, $pot - $commission);
            }
            $collected = equb_collected($id);
            $paid = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE equb_id = ? AND type = 'payout' AND status = 'successful'", [$id]);
            $fees = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE equb_id = ? AND type = 'fee' AND payment_method = 'commission' AND status = 'successful'", [$id]);
            if ($amount <= 0 || ($amount + $commission) > ($collected - $paid - $fees)) {
                throw new RuntimeException('Payout plus admin commission cannot exceed available collected funds.');
            }
            create_transaction([
                'member_id' => $memberId,
                'equb_id' => $id,
                'type' => 'payout',
                'amount' => $amount,
                'payment_method' => trim((string) ($_POST['payment_method'] ?? 'manual')),
                'reference_no' => trim((string) ($_POST['reference_no'] ?? '')),
                'status' => 'successful',
                'notes' => 'Authorized admin payout record',
                'idempotency_key' => 'payout-' . $id . '-' . $memberId . '-' . date('YmdHis'),
            ]);
            if ($commission > 0) {
                create_transaction([
                    'member_id' => $memberId,
                    'equb_id' => $id,
                    'type' => 'fee',
                    'amount' => $commission,
                    'payment_method' => 'commission',
                    'status' => 'successful',
                    'notes' => 'Admin commission from Equb payout',
                    'idempotency_key' => 'commission-' . $id . '-' . $memberId . '-' . date('YmdHis'),
                ]);
            }
            sms_notify_payout($equb, $memberId, $amount);
            flash_set('success', 'Payout recorded after confirmation.');
        }
    } catch (Throwable $e) {
        flash_set('error', $e->getMessage());
    }
    redirect('equb.php?id=' . $id);
}

$members = db()->prepare('SELECT m.*, em.joined_at, em.status AS membership_status FROM equb_members em JOIN members m ON m.id = em.member_id WHERE em.equb_id = ? ORDER BY em.id');
$members->execute([$id]);
$members = $members->fetchAll();
$txns = db()->prepare('SELECT t.*, m.full_name FROM transactions t LEFT JOIN members m ON m.id = t.member_id WHERE t.equb_id = ? ORDER BY t.id DESC');
$txns->execute([$id]);
$txns = $txns->fetchAll();
$availableMembers = db()->query("SELECT id, full_name FROM members WHERE status = 'active' AND deleted_at IS NULL ORDER BY full_name")->fetchAll();
$collected = equb_collected($id);
$paidOut = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE equb_id = ? AND type = 'payout' AND status = 'successful'", [$id]);
$pending = array_filter($txns, fn($txn) => in_array($txn['status'], ['pending', 'processing'], true) && $txn['type'] === 'contribution');
$logs = db()->prepare("SELECT * FROM audit_logs WHERE entity_type = 'equb' AND entity_id = ? ORDER BY id DESC LIMIT 20");
$logs->execute([$id]);
$logs = $logs->fetchAll();
$draws = equb_draws_for($id);

dash_start($equb['name'], 'admin', 'equb.php');
?>
<div class="page-head">
    <div>
        <h1><?= h($equb['name']) ?></h1>
        <p class="muted">Equb ID <?= $id ?> · <span class="badge <?= h($equb['status']) ?>"><?= h($equb['status']) ?></span></p>
    </div>
    <a class="btn secondary" href="export.php?type=equb&id=<?= $id ?>">Export report</a>
</div>
<div class="stat-grid">
    <article class="stat-card"><span>Members</span><strong><?= count($members) ?> / <?= (int) $equb['total_members'] ?></strong></article>
    <article class="stat-card"><span>Collected</span><strong><?= h(money_format_minor($collected)) ?></strong></article>
    <article class="stat-card"><span>Paid out</span><strong><?= h(money_format_minor($paidOut)) ?></strong></article>
    <article class="stat-card"><span>Available slots</span><strong><?= max(0, (int) $equb['total_members'] - count($members)) ?></strong></article>
</div>
<section class="detail-card">
    <h2>Equb overview and configuration</h2>
    <dl class="dl-grid">
        <div><dt>Contribution</dt><dd><?= h(money_format_minor((int) $equb['contribution_amount'])) ?> / <?= h(equb_frequency_label($equb['contribution_frequency'])) ?></dd></div>
        <div><dt>Start / End</dt><dd><?= h($equb['start_date'] ?: '—') ?> → <?= h($equb['end_date'] ?: '—') ?></dd></div>
        <div><dt>First payment</dt><dd>Due when the member joins</dd></div>
        <div><dt>Payout frequency</dt><dd><?= h(equb_frequency_label($equb['payout_frequency'] ?: $equb['contribution_frequency'])) ?></dd></div>
        <div><dt>Late paying penalty</dt><dd><?= h(fee_label($equb['late_fee_type'] ?? 'fixed', (int) ($equb['late_fee_value'] ?? 0))) ?></dd></div>
        <div><dt>Admin commission</dt><dd><?= h(fee_label($equb['commission_type'] ?? 'fixed', (int) ($equb['commission_value'] ?? 0))) ?></dd></div>
        <?php if ($equb['status'] === 'inactive'): ?><div><dt>Inactivity reason</dt><dd><?= h($equb['inactive_reason'] ?: '—') ?></dd></div><?php endif; ?>
        <?php if ($equb['status'] === 'canceled'): ?>
            <div><dt>Cancellation reason</dt><dd><?= h($equb['cancel_reason']) ?></dd></div>
            <div><dt>Canceled</dt><dd><?= h($equb['canceled_at']) ?> by <?= h($equb['canceled_by']) ?></dd></div>
            <div><dt>Refund status</dt><dd>Review outstanding refunds. Cancellation does not settle obligations automatically.</dd></div>
        <?php endif; ?>
        <?php if ($equb['status'] === 'completed'): ?><div><dt>Completed</dt><dd><?= h($equb['completed_at']) ?></dd></div><?php endif; ?>
    </dl>
</section>

<?php if (!$readonly): ?>
<section class="form-card">
    <h2>Edit allowed settings</h2>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="update">
        <div class="form-grid">
            <div class="field"><label>Name</label><input name="name" value="<?= h($equb['name']) ?>" required></div>
            <div class="field"><label>Contribution frequency</label>
                <select name="contribution_frequency" id="contributionFrequency" required>
                    <?php foreach (equb_frequencies() as $value => $label): ?>
                        <option value="<?= h($value) ?>" <?= $equb['contribution_frequency'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label>Payout frequency</label><input id="payoutFrequencyPreview" value="<?= h(equb_frequency_label($equb['contribution_frequency'])) ?>" readonly></div>
            <div class="field"><label>Start date</label><input type="date" name="start_date" id="startDate" value="<?= h($equb['start_date']) ?>" required></div>
            <div class="field"><label>End date</label><input type="date" id="endDatePreview" value="<?= h($equb['end_date']) ?>" readonly></div>
            <input type="hidden" id="totalMembers" value="<?= (int) $equb['total_members'] ?>">
            <div class="field"><label>First payment</label><input value="Due when the member joins" readonly></div>
            <div class="field"><label>Late paying penalty type</label>
                <select name="late_fee_type">
                    <option value="fixed" <?= ($equb['late_fee_type'] ?? '') !== 'percent' ? 'selected' : '' ?>>Fixed</option>
                    <option value="percent" <?= ($equb['late_fee_type'] ?? '') === 'percent' ? 'selected' : '' ?>>%</option>
                </select>
            </div>
            <div class="field"><label>Late paying penalty fee</label><input name="late_fee_value" value="<?= ($equb['late_fee_type'] ?? '') === 'percent' ? h(number_format(((int) ($equb['late_fee_value'] ?? 0)) / 100, 2, '.', '')) : h(number_format(((int) ($equb['late_fee_value'] ?? 0)) / 100, 2, '.', '')) ?>"></div>
            <div class="field"><label>Admin commission type</label>
                <select name="commission_type">
                    <option value="fixed" <?= ($equb['commission_type'] ?? '') !== 'percent' ? 'selected' : '' ?>>Fixed</option>
                    <option value="percent" <?= ($equb['commission_type'] ?? '') === 'percent' ? 'selected' : '' ?>>%</option>
                </select>
            </div>
            <div class="field"><label>Admin commission from Equb</label><input name="commission_value" value="<?= h(number_format(((int) ($equb['commission_value'] ?? 0)) / 100, 2, '.', '')) ?>"></div>
        </div>
        <p><button class="btn" type="submit">Save settings</button></p>
    </form>
</section>
<section class="panel">
    <h2>Lifecycle actions</h2>
    <?php if (in_array($equb['status'], ['upcoming', 'inactive'], true)): ?>
        <form method="post" class="quick-actions"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="activate"><button class="btn" type="submit">Activate Equb</button></form>
    <?php endif; ?>
    <?php if ($equb['status'] === 'active'): ?>
        <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="draw_winner"><p><button class="btn" type="submit" data-confirm="Draw the next Equb winner now? Members will receive an SMS.">Draw winner</button></p></form>
        <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="pause"><label>Pause reason</label><input name="reason"><p><button class="btn secondary" type="submit">Pause Equb</button></p></form>
        <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="complete"><button class="btn secondary" type="submit" data-confirm="Mark this Equb completed? It will become read-only.">Mark completed</button></form>
    <?php endif; ?>
    <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="cancel"><label>Cancellation reason</label><input name="reason" required><p><button class="btn danger" type="submit" data-confirm="Cancel this Equb? Financial obligations still need review.">Cancel Equb</button></p></form>
</section>
<section class="form-card">
    <h2>Manage members</h2>
    <form method="post" class="filters">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="add_member">
        <select name="member_id" required>
            <option value="">Select member</option>
            <?php foreach ($availableMembers as $row): ?><option value="<?= (int) $row['id'] ?>"><?= h($row['full_name']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn" type="submit">Add member</button>
    </form>
    <form method="post" class="filters">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="record_contribution">
        <select name="member_id" required>
            <option value="">Contribution member</option>
            <?php foreach ($members as $row): ?><option value="<?= (int) $row['id'] ?>"><?= h($row['full_name']) ?></option><?php endforeach; ?>
        </select>
        <input name="payment_method" placeholder="Payment method">
        <input name="reference_no" placeholder="Reference number">
        <button class="btn secondary" type="submit">Record contribution</button>
    </form>
    <form method="post" class="filters">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="action" value="record_payout">
        <select name="member_id" required>
            <option value="">Payout member</option>
            <?php foreach ($members as $row): ?><option value="<?= (int) $row['id'] ?>"><?= h($row['full_name']) ?></option><?php endforeach; ?>
        </select>
        <input name="amount" placeholder="Leave blank to use pot minus commission">
        <input name="payment_method" placeholder="Payment method">
        <input name="reference_no" placeholder="Reference number">
        <label class="check"><input type="checkbox" name="confirm_payout" value="1" required> Confirm authorized payout</label>
        <button class="btn danger" type="submit" data-confirm="Record this payout? This does not send money through a payment provider.">Record payout</button>
    </form>
</section>
<?php endif; ?>

<section class="panel">
    <h2>Draw history</h2>
    <?php if (!$draws): ?><p class="empty">No winner has been drawn yet.</p><?php endif; ?>
    <?php foreach ($draws as $draw): ?>
        <p><strong><?= h($draw['full_name']) ?></strong> · drawn <?= h($draw['drawn_at']) ?></p>
    <?php endforeach; ?>
</section>
<section class="panel">
    <h2>Participants</h2>
    <?php if (!$members): ?><p class="empty">No participants yet.</p><?php endif; ?>
    <?php foreach ($members as $row): ?>
        <p><a href="member.php?id=<?= (int) $row['id'] ?>"><?= h($row['full_name']) ?></a> · joined <?= h($row['joined_at']) ?></p>
    <?php endforeach; ?>
</section>
<section class="panel">
    <h2>Payment, contribution, and payout history</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Member</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php if (!$txns): ?><tr><td colspan="6" class="empty">No financial activity yet.</td></tr><?php endif; ?>
            <?php foreach ($txns as $txn): ?>
                <tr>
                    <td><a href="transaction.php?id=<?= (int) $txn['id'] ?>"><?= h($txn['txn_code']) ?></a></td>
                    <td><?= h($txn['full_name'] ?: '—') ?></td>
                    <td><?= h($txn['type']) ?></td>
                    <td><?= h(money_format_minor((int) $txn['amount'])) ?></td>
                    <td><span class="badge <?= h($txn['status']) ?>"><?= h($txn['status']) ?></span></td>
                    <td><?= h($txn['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="muted">Pending contributions: <?= count($pending) ?>. Missed contributions are those still unpaid after the payment deadline.</p>
</section>
<section class="panel">
    <h2>Equb activity timeline</h2>
    <ul class="timeline">
        <?php if (!$logs): ?><li class="empty">No activity yet.</li><?php endif; ?>
        <?php foreach ($logs as $log): ?><li><strong><?= h($log['action']) ?></strong> · <?= h($log['details']) ?><br><span class="muted"><?= h($log['created_at']) ?></span></li><?php endforeach; ?>
    </ul>
</section>
<?php dash_end(); ?>
