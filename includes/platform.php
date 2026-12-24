<?php
declare(strict_types=1);

function money_to_minor(string $amount): int
{
    $normalized = str_replace([',', ' '], '', trim($amount));
    if (!is_numeric($normalized)) {
        return 0;
    }

    return (int) round(((float) $normalized) * 100);
}

function money_format_minor(int $amount): string
{
    return number_format($amount / 100, 2) . ' ' . setting('currency', 'ETB');
}

function mask_secret(?string $value): string
{
    $value = (string) $value;
    if ($value === '') {
        return 'Not set';
    }
    if (strlen($value) <= 8) {
        return str_repeat('•', strlen($value));
    }

    return substr($value, 0, 4) . str_repeat('•', max(4, strlen($value) - 8)) . substr($value, -4);
}

function mask_account(?string $value): string
{
    $value = (string) $value;
    if ($value === '') {
        return '—';
    }
    if (strlen($value) <= 4) {
        return str_repeat('•', strlen($value));
    }

    return str_repeat('•', strlen($value) - 4) . substr($value, -4);
}

function mask_fan(?string $fan): string
{
    $fan = normalize_fan((string) $fan);
    if (strlen($fan) < 8) {
        return '••••';
    }

    return substr($fan, 0, 4) . ' •••• •••• ' . substr($fan, -4);
}

function audit_log(string $action, ?string $entityType = null, ?int $entityId = null, string $details = ''): void
{
    $actorType = !empty($_SESSION['admin_id']) ? 'admin' : (!empty($_SESSION['member_id']) ? 'member' : 'system');
    $actorId = !empty($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : (!empty($_SESSION['member_id']) ? (int) $_SESSION['member_id'] : null);
    $stmt = db()->prepare('INSERT INTO audit_logs (actor_type, actor_id, action, entity_type, entity_id, details, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$actorType, $actorId, $action, $entityType, $entityId, $details, date('c')]);
}

function activity_log(?int $memberId, string $action, string $details = ''): void
{
    $stmt = db()->prepare('INSERT INTO activity_logs (member_id, action, details, created_at) VALUES (?, ?, ?, ?)');
    $stmt->execute([$memberId, $action, $details, date('c')]);
}

function record_login(string $actorType, ?int $actorId, string $identifier, bool $success): void
{
    $stmt = db()->prepare('INSERT INTO login_history (actor_type, actor_id, identifier, success, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $actorType,
        $actorId,
        $identifier,
        $success ? 1 : 0,
        $_SERVER['REMOTE_ADDR'] ?? '',
        substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 240),
        date('c'),
    ]);
}

function paginate(int $total, int $page, int $perPage = 15): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);

    return [
        'page' => $page,
        'pages' => $pages,
        'per_page' => $perPage,
        'offset' => ($page - 1) * $perPage,
        'total' => $total,
    ];
}

function query_value(string $sql, array $params = [])
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

function next_txn_code(): string
{
    return 'TXN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

function create_transaction(array $data): int
{
    $allowedTypes = ['contribution', 'payout', 'refund', 'deposit', 'withdrawal', 'fee', 'adjustment'];
    $allowedStatus = ['pending', 'processing', 'successful', 'failed', 'reversed', 'refunded'];

    if (!in_array($data['type'] ?? '', $allowedTypes, true)) {
        throw new InvalidArgumentException('Invalid transaction type.');
    }
    if (!in_array($data['status'] ?? 'pending', $allowedStatus, true)) {
        throw new InvalidArgumentException('Invalid transaction status.');
    }
    if ((int) ($data['amount'] ?? 0) <= 0) {
        throw new InvalidArgumentException('Amount must be greater than zero.');
    }

    $idempotency = $data['idempotency_key'] ?? null;
    if ($idempotency) {
        $existing = query_value('SELECT id FROM transactions WHERE idempotency_key = ?', [$idempotency]);
        if ($existing) {
            return (int) $existing;
        }
    }

    if (($data['type'] ?? '') === 'contribution' && !empty($data['member_id']) && !empty($data['equb_id'])) {
        $dup = query_value(
            "SELECT id FROM transactions WHERE member_id = ? AND equb_id = ? AND type = 'contribution' AND status IN ('pending','processing','successful') AND date(created_at) = date('now')",
            [(int) $data['member_id'], (int) $data['equb_id']]
        );
        if ($dup) {
            throw new RuntimeException('A contribution for this member and Equb already exists today.');
        }
    }

    $stmt = db()->prepare('
        INSERT INTO transactions (txn_code, member_id, equb_id, type, amount, payment_method, reference_no, status, notes, related_txn_id, idempotency_key, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ');
    $stmt->execute([
        $data['txn_code'] ?? next_txn_code(),
        $data['member_id'] ?? null,
        $data['equb_id'] ?? null,
        $data['type'],
        (int) $data['amount'],
        $data['payment_method'] ?? null,
        $data['reference_no'] ?? null,
        $data['status'] ?? 'pending',
        $data['notes'] ?? null,
        $data['related_txn_id'] ?? null,
        $idempotency,
        date('c'),
        date('c'),
    ]);

    $id = (int) db()->lastInsertId();
    audit_log('transaction_created', 'transaction', $id, ($data['type'] ?? '') . ' ' . ($data['status'] ?? 'pending'));

    return $id;
}

function transition_transaction(int $id, string $nextStatus, string $reason = ''): void
{
    $stmt = db()->prepare('SELECT * FROM transactions WHERE id = ?');
    $stmt->execute([$id]);
    $txn = $stmt->fetch();
    if (!$txn) {
        throw new RuntimeException('Transaction not found.');
    }

    $current = $txn['status'];
    if ($current === 'successful' && !in_array($nextStatus, ['reversed', 'refunded'], true)) {
        throw new RuntimeException('Successful transactions can only be reversed or refunded through an audit record.');
    }

    $allowed = [
        'pending' => ['processing', 'successful', 'failed'],
        'processing' => ['successful', 'failed'],
        'failed' => ['pending'],
        'successful' => ['reversed', 'refunded'],
        'reversed' => [],
        'refunded' => [],
    ];

    if (!in_array($nextStatus, $allowed[$current] ?? [], true)) {
        throw new RuntimeException('That status change is not allowed.');
    }

    if (in_array($nextStatus, ['reversed', 'refunded'], true)) {
        create_transaction([
            'member_id' => $txn['member_id'],
            'equb_id' => $txn['equb_id'],
            'type' => $nextStatus === 'refunded' ? 'refund' : 'adjustment',
            'amount' => (int) $txn['amount'],
            'payment_method' => $txn['payment_method'],
            'reference_no' => $txn['reference_no'],
            'status' => 'successful',
            'notes' => $reason !== '' ? $reason : ('Correction of ' . $txn['txn_code']),
            'related_txn_id' => $id,
            'idempotency_key' => 'corr-' . $id . '-' . $nextStatus,
        ]);
    }

    $update = db()->prepare('UPDATE transactions SET status = ?, notes = COALESCE(?, notes), updated_at = ? WHERE id = ?');
    $update->execute([$nextStatus, $reason !== '' ? $reason : null, date('c'), $id]);
    audit_log('transaction_status', 'transaction', $id, $current . ' -> ' . $nextStatus);
}

function equb_member_count(int $equbId): int
{
    return (int) query_value("SELECT COUNT(*) FROM equb_members WHERE equb_id = ? AND status != 'left'", [$equbId]);
}

function equb_collected(int $equbId): int
{
    return (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE equb_id = ? AND type = 'contribution' AND status = 'successful'", [$equbId]);
}

function member_contribution_total(int $memberId): int
{
    return (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE member_id = ? AND type = 'contribution' AND status = 'successful'", [$memberId]);
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function system_name(): string
{
    return setting('system_name', 'Digital Equb') ?: 'Digital Equb';
}

function ui_date(?string $value): string
{
    if (!$value) {
        return '—';
    }

    $time = strtotime($value);
    return $time ? date('M j, Y', $time) : $value;
}

function equb_fill_percent(int $equbId, int $totalMembers): int
{
    $totalMembers = max(1, $totalMembers);
    return min(100, (int) round((equb_member_count($equbId) / $totalMembers) * 100));
}

function equb_frequencies(): array
{
    return [
        'daily' => 'Daily',
        'weekly' => 'Weekly',
        'biweekly' => 'Bi-weekly',
        'monthly' => 'Monthly',
    ];
}

function equb_frequency_label(?string $frequency): string
{
    $options = equb_frequencies();
    return $options[$frequency ?? ''] ?? (string) $frequency;
}

function equb_add_frequency(string $startDate, string $frequency, int $steps): ?string
{
    $start = DateTimeImmutable::createFromFormat('Y-m-d', $startDate);
    if (!$start || $steps < 0) {
        return null;
    }

    $next = match ($frequency) {
        'daily' => $start->modify('+' . $steps . ' days'),
        'weekly' => $start->modify('+' . ($steps * 7) . ' days'),
        'biweekly' => $start->modify('+' . ($steps * 14) . ' days'),
        'monthly' => $start->modify('+' . $steps . ' months'),
        default => null,
    };

    return $next ? $next->format('Y-m-d') : null;
}

function equb_end_date(string $startDate, string $frequency, int $totalMembers): ?string
{
    if ($startDate === '' || $totalMembers < 1) {
        return null;
    }

    return equb_add_frequency($startDate, $frequency, max(0, $totalMembers - 1));
}

function fee_value_to_store(string $type, string $raw): int
{
    $normalized = str_replace([',', ' '], '', trim($raw));
    if ($normalized === '' || !is_numeric($normalized) || (float) $normalized < 0) {
        return 0;
    }

    if ($type === 'percent') {
        return (int) round(((float) $normalized) * 100);
    }

    return money_to_minor($normalized);
}

function fee_label(?string $type, int $value): string
{
    if ($value <= 0) {
        return 'None';
    }

    if ($type === 'percent') {
        return rtrim(rtrim(number_format($value / 100, 2), '0'), '.') . '%';
    }

    return money_format_minor($value);
}

function fee_calculate(int $baseAmount, ?string $type, int $value): int
{
    if ($value <= 0 || $baseAmount <= 0) {
        return 0;
    }

    if ($type === 'percent') {
        return (int) round($baseAmount * $value / 10000);
    }

    return $value;
}

function member_paid_contribution_count(int $equbId, int $memberId): int
{
    return (int) query_value(
        "SELECT COUNT(*) FROM transactions WHERE equb_id = ? AND member_id = ? AND type = 'contribution' AND status = 'successful'",
        [$equbId, $memberId]
    );
}

function equb_next_due_date(array $equb, string $joinedAt, int $paidCount): string
{
    if ($paidCount <= 0) {
        return substr($joinedAt, 0, 10) ?: date('Y-m-d');
    }

    $start = $equb['start_date'] ?: substr($joinedAt, 0, 10);
    return equb_add_frequency($start, (string) $equb['contribution_frequency'], $paidCount) ?: $start;
}

function create_first_contribution(array $equb, int $memberId, string $method = '', string $reference = '', string $status = 'pending'): int
{
    return create_transaction([
        'member_id' => $memberId,
        'equb_id' => (int) $equb['id'],
        'type' => 'contribution',
        'amount' => (int) $equb['contribution_amount'],
        'payment_method' => $method !== '' ? $method : 'manual',
        'reference_no' => $reference !== '' ? $reference : null,
        'status' => $status,
        'notes' => 'First contribution due on joining',
        'idempotency_key' => 'join-contrib-' . (int) $equb['id'] . '-' . $memberId,
    ]);
}

function join_equb_member(array $equb, int $memberId, string $method = '', string $reference = '', string $status = 'pending'): void
{
    if (equb_member_count((int) $equb['id']) >= (int) $equb['total_members']) {
        throw new RuntimeException('This Equb has no remaining membership slots.');
    }

    db()->prepare('INSERT OR IGNORE INTO equb_members (equb_id, member_id, status, joined_at) VALUES (?, ?, ?, ?)')
        ->execute([(int) $equb['id'], $memberId, 'joined', date('c')]);
    create_first_contribution($equb, $memberId, $method, $reference, $status);
    sms_notify_join($equb, $memberId);
}

function apply_late_fee_if_needed(array $equb, int $memberId, string $joinedAt): void
{
    $paidCount = member_paid_contribution_count((int) $equb['id'], $memberId);
    $due = equb_next_due_date($equb, $joinedAt, $paidCount);
    if (date('Y-m-d') <= $due) {
        return;
    }

    $fee = fee_calculate((int) $equb['contribution_amount'], $equb['late_fee_type'] ?? 'fixed', (int) ($equb['late_fee_value'] ?? 0));
    if ($fee <= 0) {
        return;
    }

    create_transaction([
        'member_id' => $memberId,
        'equb_id' => (int) $equb['id'],
        'type' => 'fee',
        'amount' => $fee,
        'payment_method' => 'late_penalty',
        'status' => 'pending',
        'notes' => 'Late payment penalty after ' . $due,
        'idempotency_key' => 'late-fee-' . (int) $equb['id'] . '-' . $memberId . '-' . ($paidCount + 1),
    ]);
    sms_notify_late_fee($equb, $memberId, $fee);
}
