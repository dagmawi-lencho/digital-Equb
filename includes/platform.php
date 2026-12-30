<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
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
        return t('Not set');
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

function random_digit_string(int $length): string
{
    $value = '';
    for ($i = 0; $i < $length; $i++) {
        $value .= (string) random_int(0, 9);
    }

    return $value;
}

function random_alnum_string(int $length): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $value = '';
    $max = strlen($alphabet) - 1;
    for ($i = 0; $i < $length; $i++) {
        $value .= $alphabet[random_int(0, $max)];
    }

    return $value;
}

function unique_public_code(string $table, string $column, callable $factory): string
{
    for ($attempt = 0; $attempt < 40; $attempt++) {
        $code = (string) $factory();
        $exists = query_value('SELECT 1 FROM ' . $table . ' WHERE ' . $column . ' = ?', [$code]);
        if (!$exists) {
            return $code;
        }
    }

    throw new RuntimeException('Could not generate a unique ID.');
}

function next_member_code(): string
{
    return unique_public_code('members', 'member_code', static fn (): string => 'WCU' . random_digit_string(4));
}

function next_equb_code(): string
{
    return unique_public_code('equbs', 'equb_code', static fn (): string => 'WCU' . random_digit_string(6));
}

function next_txn_code(): string
{
    return unique_public_code('transactions', 'txn_code', static fn (): string => 'WCU' . random_alnum_string(8));
}

function member_public_id(array|int|string|null $member): string
{
    if (is_array($member)) {
        $code = strtoupper(trim((string) ($member['member_code'] ?? '')));
        if (preg_match('/^WCU\d{4}$/', $code)) {
            return $code;
        }
        $member = (int) ($member['id'] ?? 0);
    } elseif (is_string($member) && preg_match('/^WCU\d{4}$/i', trim($member))) {
        return strtoupper(trim($member));
    }

    $id = (int) $member;
    if ($id < 1) {
        return '';
    }

    return strtoupper((string) (query_value('SELECT member_code FROM members WHERE id = ?', [$id]) ?: ''));
}

function equb_public_id(array|int|string|null $equb): string
{
    if (is_array($equb)) {
        $code = strtoupper(trim((string) ($equb['equb_code'] ?? '')));
        if (preg_match('/^WCU\d{6}$/', $code)) {
            return $code;
        }
        $equb = (int) ($equb['id'] ?? $equb['equb_id'] ?? 0);
    } elseif (is_string($equb) && preg_match('/^WCU\d{6}$/i', trim($equb))) {
        return strtoupper(trim($equb));
    }

    $id = (int) $equb;
    if ($id < 1) {
        return '';
    }

    return strtoupper((string) (query_value('SELECT equb_code FROM equbs WHERE id = ?', [$id]) ?: ''));
}

function txn_public_id(array|int|string|null $txn): string
{
    if (is_array($txn)) {
        $code = strtoupper(trim((string) ($txn['txn_code'] ?? '')));
        if ($code !== '') {
            return $code;
        }
        $txn = (int) ($txn['id'] ?? 0);
    } elseif (is_string($txn) && preg_match('/^WCU[A-Z0-9]{8}$/i', trim($txn))) {
        return strtoupper(trim($txn));
    }

    $id = (int) $txn;
    if ($id < 1) {
        return '';
    }

    return strtoupper((string) (query_value('SELECT txn_code FROM transactions WHERE id = ?', [$id]) ?: ''));
}

function resolve_member_id(mixed $ref): int
{
    $ref = strtoupper(trim((string) $ref));
    if ($ref === '') {
        return 0;
    }
    if (preg_match('/^WCU\d{4}$/', $ref)) {
        return (int) query_value('SELECT id FROM members WHERE member_code = ?', [$ref]);
    }

    return ctype_digit($ref) ? (int) $ref : 0;
}

function resolve_equb_id(mixed $ref): int
{
    $ref = strtoupper(trim((string) $ref));
    if ($ref === '') {
        return 0;
    }
    if (preg_match('/^WCU\d{6}$/', $ref)) {
        return (int) query_value('SELECT id FROM equbs WHERE equb_code = ?', [$ref]);
    }

    return ctype_digit($ref) ? (int) $ref : 0;
}

function resolve_txn_id(mixed $ref): int
{
    $ref = strtoupper(trim((string) $ref));
    if ($ref === '') {
        return 0;
    }
    if (preg_match('/^WCU[A-Z0-9]{8}$/', $ref)) {
        return (int) query_value('SELECT id FROM transactions WHERE txn_code = ?', [$ref]);
    }

    return ctype_digit($ref) ? (int) $ref : 0;
}

function backfill_public_codes(): void
{
    foreach (db()->query("SELECT id FROM members WHERE member_code IS NULL OR member_code = ''") as $row) {
        db()->prepare('UPDATE members SET member_code = ? WHERE id = ?')->execute([next_member_code(), (int) $row['id']]);
    }
    foreach (db()->query("SELECT id FROM equbs WHERE equb_code IS NULL OR equb_code = ''") as $row) {
        db()->prepare('UPDATE equbs SET equb_code = ? WHERE id = ?')->execute([next_equb_code(), (int) $row['id']]);
    }

    $txns = db()->query('SELECT id, txn_code FROM transactions')->fetchAll();
    foreach ($txns as $txn) {
        $old = (string) $txn['txn_code'];
        if (preg_match('/^WCU[A-Z0-9]{8}$/', $old)) {
            continue;
        }
        $new = next_txn_code();
        db()->prepare('UPDATE transactions SET txn_code = ? WHERE id = ?')->execute([$new, (int) $txn['id']]);
        db()->prepare('UPDATE transactions SET notes = REPLACE(notes, ?, ?) WHERE notes LIKE ?')->execute([$old, $new, '%' . $old . '%']);
    }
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
    return (int) query_value(
        "SELECT COUNT(*) FROM equb_members em
         JOIN members m ON m.id = em.member_id
         WHERE em.equb_id = ? AND em.status != 'left' AND m.deleted_at IS NULL",
        [$equbId]
    );
}

function equb_collected(int $equbId): int
{
    return (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE equb_id = ? AND type = 'contribution' AND status = 'successful'", [$equbId]);
}

function equb_available_funds(int $equbId): int
{
    $paid = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE equb_id = ? AND type = 'payout' AND status = 'successful'", [$equbId]);
    $fees = (int) query_value("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE equb_id = ? AND type = 'fee' AND payment_method = 'commission' AND status = 'successful'", [$equbId]);

    return max(0, equb_collected($equbId) - $paid - $fees);
}

function equb_round_contribution_needed(int $equbId): int
{
    return max(1, count(equb_draws_for($equbId)));
}

function equb_missing_round_members(array $equb): array
{
    $needed = equb_round_contribution_needed((int) $equb['id']);
    $stmt = db()->prepare("SELECT m.*, em.joined_at FROM equb_members em JOIN members m ON m.id = em.member_id WHERE em.equb_id = ? AND em.status != 'left' AND m.deleted_at IS NULL ORDER BY em.id");
    $stmt->execute([(int) $equb['id']]);
    $missing = [];
    foreach ($stmt->fetchAll() as $row) {
        if (member_paid_contribution_count((int) $equb['id'], (int) $row['id']) < $needed) {
            $missing[] = $row;
        }
    }

    return $missing;
}

function equb_payout_block_reason(array $equb): string
{
    $missing = equb_missing_round_members($equb);
    if ($missing) {
        $names = implode(', ', array_map(static fn(array $row): string => (string) $row['full_name'], $missing));
        if (count($missing) === 1) {
            return t('{name} still needs to pay this round before payout.', ['name' => $names]);
        }
        return t('{names} still need to pay this round before payout.', ['names' => $names]);
    }

    $pot = (int) $equb['contribution_amount'] * max(1, equb_member_count((int) $equb['id']));
    $commission = fee_calculate($pot, $equb['commission_type'] ?? 'fixed', (int) ($equb['commission_value'] ?? 0));
    $needed = max(0, $pot);
    $available = equb_available_funds((int) $equb['id']);
    if ($available < $needed) {
        return t('This round is not fully collected yet. Available {available}, needed {needed}.', [
            'available' => money_format_minor($available),
            'needed' => money_format_minor($needed),
        ]);
    }

    return '';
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

function payout_methods(): array
{
    return [
        'cbe' => 'CBE',
        'telebirr' => 'Telebirr',
    ];
}

function member_payout_account(?array $member): ?array
{
    if (!$member) {
        return null;
    }
    $method = strtolower(trim((string) ($member['payout_method'] ?? '')));
    $account = trim((string) ($member['payout_account'] ?? ''));
    if (!isset(payout_methods()[$method]) || $account === '') {
        return null;
    }

    return [
        'method' => $method,
        'account' => $account,
        'holder' => trim((string) ($member['payout_holder'] ?? '')) ?: (string) ($member['full_name'] ?? ''),
        'saved_at' => (string) ($member['payout_saved_at'] ?? ''),
    ];
}

function member_latest_draw(int $memberId): ?array
{
    $stmt = db()->prepare('SELECT d.*, e.name AS equb_name FROM equb_draws d JOIN equbs e ON e.id = d.equb_id WHERE d.member_id = ? ORDER BY d.id DESC LIMIT 1');
    $stmt->execute([$memberId]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function member_draws(int $memberId): array
{
    $stmt = db()->prepare('SELECT d.*, e.name AS equb_name FROM equb_draws d JOIN equbs e ON e.id = d.equb_id WHERE d.member_id = ? ORDER BY d.id DESC');
    $stmt->execute([$memberId]);

    return $stmt->fetchAll();
}

function save_member_payout_account(int $memberId, string $method, string $account, string $holder): void
{
    $method = strtolower(trim($method));
    $holder = trim($holder);
    $account = trim($account);
    if (!isset(payout_methods()[$method])) {
        throw new RuntimeException('Choose CBE or Telebirr for your payout account.');
    }
    if ($holder === '') {
        throw new RuntimeException('Enter the account holder name.');
    }
    if ($method === 'telebirr') {
        $normalized = normalize_phone($account);
        if ($normalized === '') {
            throw new RuntimeException('Enter the Telebirr phone number that should receive the payout.');
        }
        $account = $normalized;
    } else {
        $digits = preg_replace('/\D+/', '', $account) ?? '';
        if (strlen($digits) < 8) {
            throw new RuntimeException('Enter the CBE account number that should receive the payout.');
        }
        $account = $digits;
    }

    db()->prepare('UPDATE members SET payout_method = ?, payout_account = ?, payout_holder = ?, payout_saved_at = ? WHERE id = ?')
        ->execute([$method, $account, $holder, date('c'), $memberId]);
}

function mark_celebration_seen(int $memberId, int $drawId): void
{
    db()->prepare('UPDATE members SET celebration_seen_draw_id = ? WHERE id = ?')->execute([$drawId, $memberId]);
}

function winner_congrats_message(array $member, array $draw): string
{
    return t('Congratulations {name}. You were drawn for {equb}. Your payout will follow.', [
        'name' => (string) $member['full_name'],
        'equb' => (string) ($draw['equb_name'] ?? ''),
    ]);
}

function celebration_ceremony_html(array $member, array $draw, bool $needsAccount): string
{
    $html = '<div class="ceremony" data-ceremony>';
    $html .= '<canvas class="ceremony-confetti" data-confetti aria-hidden="true"></canvas>';
    $html .= '<div class="ceremony-card" role="dialog" aria-modal="true" aria-labelledby="ceremonyTitle">';
    $html .= '<p class="ceremony-kicker">' . h(t('Winner ceremony')) . '</p>';
    $html .= '<h2 id="ceremonyTitle">' . h(t('Congratulations')) . '</h2>';
    $html .= '<p class="ceremony-name">' . h((string) $member['full_name']) . '</p>';
    $html .= '<p>' . h(winner_congrats_message($member, $draw)) . '</p>';
    $html .= '<p class="muted">' . h(t('Drawn')) . ' ' . h(ui_date((string) $draw['drawn_at'])) . '</p>';
    $html .= '<div class="ceremony-actions">';
    $html .= '<form method="post">';
    $html .= '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
    $html .= '<input type="hidden" name="action" value="claim_payout">';
    $html .= '<input type="hidden" name="draw_id" value="' . (int) $draw['id'] . '">';
    $html .= '<button class="btn" type="submit">' . h(t('Go claim')) . '</button>';
    $html .= '</form>';
    $html .= '<form method="post">';
    $html .= '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
    $html .= '<input type="hidden" name="action" value="celebration_seen">';
    $html .= '<input type="hidden" name="draw_id" value="' . (int) $draw['id'] . '">';
    $html .= '<button class="btn secondary" type="submit">' . h(t('Close')) . '</button>';
    $html .= '</form></div></div></div>';

    return $html;
}

function admin_payout_ceremony_html(array $draw): string
{
    $account = member_payout_account($draw);
    $html = '<div class="ceremony" data-ceremony>';
    $html .= '<canvas class="ceremony-confetti" data-confetti aria-hidden="true"></canvas>';
    $html .= '<div class="ceremony-card" role="dialog" aria-modal="true" aria-labelledby="adminCeremonyTitle">';
    $html .= '<p class="ceremony-kicker">' . h(t('Winner ceremony')) . '</p>';
    $html .= '<h2 id="adminCeremonyTitle">' . h(t('Pay this winner now')) . '</h2>';
    $html .= '<p class="ceremony-name">' . h((string) $draw['full_name']) . '</p>';
    $html .= '<p>' . h(t('{name} was drawn for {equb}. Pay this winner urgently.', [
        'name' => (string) $draw['full_name'],
        'equb' => (string) ($draw['equb_name'] ?? ''),
    ])) . '</p>';
    if ($account) {
        $html .= '<p><strong>' . h(payout_methods()[$account['method']]) . '</strong> · ' . h($account['account']) . '<br>' . h($account['holder']) . '</p>';
    } else {
        $html .= '<p class="muted">' . h(t('Waiting for the winner to save a payout account.')) . '</p>';
    }
    if (!empty($draw['claimed_at'])) {
        $html .= '<p class="muted">' . h(t('The winner claimed this payout.')) . '</p>';
    }
    $html .= '<div class="ceremony-actions">';
    $html .= '<form method="post">';
    $html .= '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
    $html .= '<input type="hidden" name="action" value="admin_ceremony_pay">';
    $html .= '<input type="hidden" name="draw_id" value="' . (int) $draw['id'] . '">';
    $html .= '<button class="btn" type="submit">' . h(t('Pay now')) . '</button>';
    $html .= '</form>';
    $html .= '<form method="post">';
    $html .= '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
    $html .= '<input type="hidden" name="action" value="admin_ceremony_seen">';
    $html .= '<input type="hidden" name="draw_id" value="' . (int) $draw['id'] . '">';
    $html .= '<button class="btn secondary" type="submit">' . h(t('Close')) . '</button>';
    $html .= '</form></div></div></div>';

    return $html;
}

function admin_ceremony_draw(): ?array
{
    $draw = equb_latest_unpaid_draw();
    if (!$draw) {
        return null;
    }
    $seen = (int) ($_SESSION['admin_ceremony_seen_draw_id'] ?? 0);
    if ($seen === (int) $draw['id'] && empty($draw['claimed_at'])) {
        return null;
    }
    if ($seen === (int) $draw['id'] && !empty($_SESSION['admin_ceremony_seen_claimed']) && !empty($draw['claimed_at'])) {
        return null;
    }

    return $draw;
}

function mark_admin_ceremony_seen(int $drawId): void
{
    $_SESSION['admin_ceremony_seen_draw_id'] = $drawId;
    $claimed = (string) query_value('SELECT claimed_at FROM equb_draws WHERE id = ?', [$drawId]);
    $_SESSION['admin_ceremony_seen_claimed'] = $claimed !== '' ? 1 : 0;
}

function ui_date(?string $value): string
{
    if (!$value) {
        return '—';
    }

    $time = strtotime($value);
    if (!$time) {
        return $value;
    }
    $months = [
        'en' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        'am' => ['ጃን', 'ፌብ', 'ማር', 'ኤፕ', 'ሜይ', 'ጁን', 'ጁላ', 'ኦገ', 'ሴፕ', 'ኦክ', 'ኖቬ', 'ዲሴ'],
        'om' => ['Ama', 'Gur', 'Bit', 'Elb', 'Cam', 'Wax', 'Ado', 'Hag', 'Ful', 'Onk', 'Sad', 'Mud'],
    ];
    $lang = function_exists('app_lang') ? app_lang() : 'en';
    $month = $months[$lang][(int) date('n', $time) - 1] ?? date('M', $time);

    return $month . ' ' . date('j, Y', $time);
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
    $label = $options[$frequency ?? ''] ?? (string) $frequency;
    return function_exists('t') ? t($label) : $label;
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

function equb_first_payout_date(array $equb): string
{
    $payoutDate = trim((string) ($equb['payout_date'] ?? ''));
    if ($payoutDate !== '') {
        return $payoutDate;
    }

    return trim((string) ($equb['start_date'] ?? ''));
}

function equb_next_payout_date(array $equb, int $completedDraws): ?string
{
    $first = equb_first_payout_date($equb);
    if ($first === '') {
        return null;
    }

    $frequency = (string) (($equb['payout_frequency'] ?? '') ?: ($equb['contribution_frequency'] ?? 'monthly'));
    return equb_add_frequency($first, $frequency, max(0, $completedDraws)) ?: $first;
}

function equb_payout_draw_open(array $equb, int $completedDraws): bool
{
    if (($equb['status'] ?? '') !== 'active') {
        return false;
    }
    if (!empty($equb['id']) && equb_latest_unpaid_draw((int) $equb['id'])) {
        return false;
    }
    if (!empty($equb['id']) && !equb_draw_candidates((int) $equb['id'])) {
        return false;
    }

    $next = equb_next_payout_date($equb, $completedDraws);
    return $next === null || date('Y-m-d') >= $next;
}

function equb_draw_lock_reason(array $equb, int $completedDraws): string
{
    if (($equb['status'] ?? '') !== 'active') {
        return t('Activate this Equb before the payout draw.');
    }
    if (!empty($equb['id']) && equb_latest_unpaid_draw((int) $equb['id'])) {
        return t('Pay the current winner before the next draw.');
    }
    if (!empty($equb['id']) && !equb_draw_candidates((int) $equb['id'])) {
        return t('Every member in this Equb has already been drawn.');
    }
    $next = equb_next_payout_date($equb, $completedDraws);
    if ($next && date('Y-m-d') < $next) {
        return t('Spinner opens on the payout date ({date}).', ['date' => ui_date($next)]);
    }

    return t('Draw day. Spin automatically or manually.');
}

function equb_draw_candidates(int $equbId): array
{
    $stmt = db()->prepare("
        SELECT m.id, m.full_name
        FROM equb_members em
        JOIN members m ON m.id = em.member_id
        WHERE em.equb_id = ?
          AND m.deleted_at IS NULL
          AND m.id NOT IN (SELECT member_id FROM equb_draws WHERE equb_id = ?)
        ORDER BY em.id
    ");
    $stmt->execute([$equbId, $equbId]);

    return $stmt->fetchAll();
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
        return function_exists('t') ? t('None') : 'None';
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

function equb_contribution_rounds(array $equb): int
{
    return max(1, (int) ($equb['total_members'] ?? 1));
}

function member_contribution_due_state(array $equb, int $memberId, string $joinedAt): array
{
    $paidCount = member_paid_contribution_count((int) $equb['id'], $memberId);
    $rounds = equb_contribution_rounds($equb);
    $complete = $paidCount >= $rounds;
    $dueDate = $complete ? '' : equb_next_due_date($equb, $joinedAt, $paidCount);
    $today = date('Y-m-d');
    $open = in_array((string) ($equb['status'] ?? ''), ['upcoming', 'active'], true);
    $payable = $open && !$complete && $dueDate !== '' && $dueDate <= $today;

    return [
        'paid_count' => $paidCount,
        'rounds' => $rounds,
        'round' => $complete ? $rounds : $paidCount + 1,
        'due_date' => $dueDate,
        'complete' => $complete,
        'payable' => $payable,
        'overdue' => $payable && $dueDate < $today,
        'amount' => (int) ($equb['contribution_amount'] ?? 0),
    ];
}

function member_due_contributions(int $memberId): array
{
    $stmt = db()->prepare("SELECT e.*, em.joined_at FROM equb_members em JOIN equbs e ON e.id = em.equb_id WHERE em.member_id = ? AND e.status IN ('upcoming','active') ORDER BY e.id");
    $stmt->execute([$memberId]);
    $due = [];
    foreach ($stmt->fetchAll() as $equb) {
        $state = member_contribution_due_state($equb, $memberId, (string) $equb['joined_at']);
        if (!empty($state['payable'])) {
            $equb['due_state'] = $state;
            $due[] = $equb;
        }
    }

    return $due;
}

function record_verified_contribution(array $equb, int $memberId, string $joinedAt, string $method, string $reference): int
{
    $state = member_contribution_due_state($equb, $memberId, $joinedAt);
    if (!empty($state['complete'])) {
        throw new RuntimeException('You have paid all contributions for this Equb.');
    }
    if (empty($state['payable'])) {
        throw new RuntimeException(t('This contribution is not due yet. Next due date is {date}.', ['date' => ui_date($state['due_date'] ?: null)]));
    }

    apply_late_fee_if_needed($equb, $memberId, $joinedAt);
    $pendingJoin = query_value(
        "SELECT id FROM transactions WHERE equb_id = ? AND member_id = ? AND type = 'contribution' AND status = 'pending' AND notes = 'First contribution due on joining'",
        [(int) $equb['id'], $memberId]
    );
    if ($pendingJoin) {
        db()->prepare('UPDATE transactions SET payment_method = ?, reference_no = ?, updated_at = ? WHERE id = ?')->execute([
            $method,
            $reference,
            date('c'),
            (int) $pendingJoin,
        ]);
        transition_transaction((int) $pendingJoin, 'successful', 'Contribution verified by Verify.ET');
        $txnId = (int) $pendingJoin;
    } else {
        $txnId = create_transaction([
            'member_id' => $memberId,
            'equb_id' => (int) $equb['id'],
            'type' => 'contribution',
            'amount' => (int) $equb['contribution_amount'],
            'payment_method' => $method,
            'reference_no' => $reference,
            'status' => 'successful',
            'notes' => 'Contribution ' . (int) $state['round'] . ' of ' . (int) $state['rounds'] . ' verified by Verify.ET',
            'idempotency_key' => 'contrib-' . (int) $equb['id'] . '-' . $memberId . '-' . (int) $state['round'],
        ]);
    }
    sms_notify_contribution($equb, $memberId);
    activity_log($memberId, 'contribution', 'Paid contribution for ' . $equb['name'] . ' with ' . $method . ' ' . $reference);

    return $txnId;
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
    $memberStmt = db()->prepare('SELECT * FROM members WHERE id = ?');
    $memberStmt->execute([$memberId]);
    if (!member_payout_account($memberStmt->fetch() ?: null)) {
        throw new RuntimeException('Save a CBE or Telebirr payout account before joining an Equb.');
    }
    if (equb_member_count((int) $equb['id']) >= (int) $equb['total_members']) {
        throw new RuntimeException('This Equb has no remaining membership slots.');
    }

    db()->prepare('INSERT OR IGNORE INTO equb_members (equb_id, member_id, status, joined_at) VALUES (?, ?, ?, ?)')
        ->execute([(int) $equb['id'], $memberId, 'joined', date('c')]);
    create_first_contribution($equb, $memberId, $method, $reference, $status);
    sms_notify_join($equb, $memberId);
    equb_activate_if_full((int) $equb['id']);
}

function equb_activate_circle(array $equb): void
{
    if (($equb['status'] ?? '') === 'active') {
        return;
    }
    if (!in_array((string) ($equb['status'] ?? ''), ['upcoming', 'inactive'], true)) {
        throw new RuntimeException('This Equb cannot be activated.');
    }

    db()->prepare("UPDATE equbs SET status = 'active', inactive_reason = NULL, updated_at = ? WHERE id = ?")
        ->execute([date('c'), (int) $equb['id']]);
    $equb['status'] = 'active';
    audit_log('equb_activated', 'equb', (int) $equb['id'], 'Equb activated');
    sms_notify_equb_activated($equb);
}

function equb_activate_if_full(int $equbId): void
{
    $stmt = db()->prepare('SELECT * FROM equbs WHERE id = ?');
    $stmt->execute([$equbId]);
    $equb = $stmt->fetch();
    if (!$equb || !in_array((string) $equb['status'], ['upcoming', 'inactive'], true)) {
        return;
    }
    if (equb_member_count($equbId) < (int) $equb['total_members']) {
        return;
    }

    equb_activate_circle($equb);
}

function equb_open_with_joined_members(array $equb): array
{
    $equbId = (int) $equb['id'];
    $joined = equb_member_count($equbId);
    if ($joined < 2) {
        throw new RuntimeException('At least 2 joined members are required to open this Equb.');
    }
    if ($joined >= (int) $equb['total_members'] && ($equb['status'] ?? '') === 'active') {
        throw new RuntimeException('This Equb is already open with its joined members.');
    }

    $startDate = (string) ($equb['start_date'] ?? '');
    $frequency = (string) ($equb['contribution_frequency'] ?? 'monthly');
    $endDate = equb_end_date($startDate, $frequency, $joined);
    if (!$endDate) {
        throw new RuntimeException('Start date and a valid contribution frequency are required.');
    }

    db()->prepare('UPDATE equbs SET total_members = ?, end_date = ?, opened_with_joined = 1, updated_at = ? WHERE id = ?')
        ->execute([$joined, $endDate, date('c'), $equbId]);
    audit_log('equb_opened_joined', 'equb', $equbId, 'Opened with ' . $joined . ' joined members');

    $stmt = db()->prepare('SELECT * FROM equbs WHERE id = ?');
    $stmt->execute([$equbId]);
    $updated = $stmt->fetch() ?: $equb;
    $updated['total_members'] = $joined;
    $updated['end_date'] = $endDate;
    equb_activate_circle($updated);

    return $updated;
}

function equb_draw_is_paid(array $draw): bool
{
    return (int) query_value(
        "SELECT COUNT(*) FROM transactions WHERE equb_id = ? AND member_id = ? AND type = 'payout' AND status = 'successful' AND created_at >= ?",
        [(int) $draw['equb_id'], (int) $draw['member_id'], (string) $draw['drawn_at']]
    ) > 0;
}

function equb_unpaid_draws(): array
{
    $rows = db()->query("
        SELECT d.*, e.name AS equb_name, m.full_name, m.payout_method, m.payout_account, m.payout_holder, m.phone
        FROM equb_draws d
        JOIN equbs e ON e.id = d.equb_id
        JOIN members m ON m.id = d.member_id
        WHERE e.status = 'active'
        ORDER BY d.claimed_at IS NULL, d.id DESC
    ")->fetchAll();

    return array_values(array_filter($rows, static fn(array $draw): bool => !equb_draw_is_paid($draw)));
}

function equb_latest_unpaid_draw(int $equbId = 0): ?array
{
    foreach (equb_unpaid_draws() as $draw) {
        if ($equbId === 0 || (int) $draw['equb_id'] === $equbId) {
            return $draw;
        }
    }

    return null;
}

function member_unpaid_draw(int $memberId): ?array
{
    $draw = member_latest_draw($memberId);
    if (!$draw || equb_draw_is_paid($draw)) {
        return null;
    }

    return $draw;
}

function claim_equb_draw(int $memberId, int $drawId): void
{
    $stmt = db()->prepare('SELECT d.*, e.name AS equb_name FROM equb_draws d JOIN equbs e ON e.id = d.equb_id WHERE d.id = ? AND d.member_id = ?');
    $stmt->execute([$drawId, $memberId]);
    $draw = $stmt->fetch();
    if (!$draw) {
        throw new RuntimeException('This draw is not available to claim.');
    }
    if (equb_draw_is_paid($draw)) {
        throw new RuntimeException('This payout has already been recorded.');
    }

    $memberStmt = db()->prepare('SELECT * FROM members WHERE id = ?');
    $memberStmt->execute([$memberId]);
    $member = $memberStmt->fetch();
    if (!member_payout_account($member ?: null)) {
        throw new RuntimeException('Save a CBE or Telebirr payout account before claiming.');
    }

    if (empty($draw['claimed_at'])) {
        db()->prepare('UPDATE equb_draws SET claimed_at = ? WHERE id = ?')->execute([date('c'), $drawId]);
        activity_log($memberId, 'payout_claim', 'Claimed payout for ' . $draw['equb_name']);
        audit_log('equb_payout_claimed', 'equb', (int) $draw['equb_id'], 'Winner member ' . $memberId . ' claimed payout');
    }
}

function equb_record_payout(array $equb, int $memberId, int $amount, string $method, string $reference): int
{
    $id = (int) $equb['id'];
    $joined = (int) query_value('SELECT COUNT(*) FROM equb_members WHERE equb_id = ? AND member_id = ?', [$id, $memberId]);
    if (!$joined) {
        throw new RuntimeException('That member is not in this Equb.');
    }

    $pot = (int) $equb['contribution_amount'] * max(1, equb_member_count($id));
    $commission = fee_calculate($pot, $equb['commission_type'] ?? 'fixed', (int) ($equb['commission_value'] ?? 0));
    if ($amount <= 0) {
        $amount = max(0, $pot - $commission);
    }
    $block = equb_payout_block_reason($equb);
    if ($block !== '') {
        throw new RuntimeException($block);
    }
    if ($amount <= 0 || ($amount + $commission) > equb_available_funds($id)) {
        throw new RuntimeException('This round is not fully collected yet. Record the missing contributions, then pay the winner.');
    }

    $txnId = create_transaction([
        'member_id' => $memberId,
        'equb_id' => $id,
        'type' => 'payout',
        'amount' => $amount,
        'payment_method' => $method !== '' ? $method : 'manual',
        'reference_no' => $reference !== '' ? $reference : null,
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

    return $txnId;
}

function equb_pay_drawn_winner(array $equb, int $drawId, string $reference = ''): int
{
    $reference = trim($reference);
    if ($reference === '') {
        throw new RuntimeException('Enter the paid receipt reference number.');
    }

    $stmt = db()->prepare('SELECT * FROM equb_draws WHERE id = ? AND equb_id = ?');
    $stmt->execute([$drawId, (int) $equb['id']]);
    $draw = $stmt->fetch();
    if (!$draw) {
        throw new RuntimeException('No winner is waiting for this payout.');
    }
    if (equb_draw_is_paid($draw)) {
        throw new RuntimeException('This payout has already been recorded.');
    }

    $memberStmt = db()->prepare('SELECT * FROM members WHERE id = ?');
    $memberStmt->execute([(int) $draw['member_id']]);
    $member = $memberStmt->fetch() ?: [];
    $account = member_payout_account($member);
    if (!$account) {
        throw new RuntimeException('The winner has not saved a payout account yet.');
    }

    $txnId = equb_record_payout($equb, (int) $draw['member_id'], 0, $account['method'], $reference);
    $amount = (int) query_value('SELECT amount FROM transactions WHERE id = ?', [$txnId]);
    $_SESSION['payout_success'] = [
        'name' => (string) ($member['full_name'] ?? ''),
        'amount' => $amount,
        'reference' => $reference,
        'method' => $account['method'],
        'account' => $account['account'],
        'next_draw' => equb_next_payout_date($equb, count(equb_draws_for((int) $equb['id']))),
        'complete' => !equb_draw_candidates((int) $equb['id']),
    ];

    return $txnId;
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
