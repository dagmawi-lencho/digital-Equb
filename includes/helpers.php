<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function json_input(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);

    return is_array($data) ? $data : [];
}

function json_response(array $payload, int $status = 200): void
{
    if (isset($payload['message']) && is_string($payload['message']) && function_exists('t')) {
        $payload['message'] = t($payload['message']);
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['csrf_token'];
}

function csrf_check(?string $token): bool
{
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function normalize_fan(string $fan): string
{
    return preg_replace('/\D+/', '', $fan) ?? '';
}

function is_valid_fan(string $fan): bool
{
    return (bool) preg_match('/^\d{16}$/', $fan);
}

function is_valid_otp(string $otp): bool
{
    return (bool) preg_match('/^\d{6}$/', $otp);
}

function is_valid_login_otp(string $otp): bool
{
    return (bool) preg_match('/^\d{6}$/', $otp);
}

function normalize_phone(?string $phone): string
{
    $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
    if (str_starts_with($digits, '00251')) {
        $digits = substr($digits, 2);
    }
    if (str_starts_with($digits, '251') && strlen($digits) === 12) {
        return $digits;
    }
    if (str_starts_with($digits, '0') && strlen($digits) === 10) {
        return '251' . substr($digits, 1);
    }
    if (strlen($digits) === 9 && in_array($digits[0], ['9', '7'], true)) {
        return '251' . $digits;
    }

    return '';
}

function is_valid_login_phone(?string $phone): bool
{
    $normalized = normalize_phone($phone);

    return $normalized !== '' && (str_starts_with($normalized, '2519') || str_starts_with($normalized, '2517'));
}

function mask_phone(?string $phone): string
{
    $normalized = normalize_phone($phone);
    if ($normalized === '') {
        return '—';
    }

    return substr($normalized, 0, 4) . '****' . substr($normalized, -4);
}

function format_fan(string $fan): string
{
    $fan = normalize_fan($fan);
    return trim(chunk_split($fan, 4, ' '));
}

function parse_dob(?string $dob): ?DateTimeImmutable
{
    if (!$dob) {
        return null;
    }

    $dob = trim($dob);
    $formats = ['Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y', 'Y-m-d H:i:s', 'Y/m/d H:i:s'];

    foreach ($formats as $format) {
        $date = DateTimeImmutable::createFromFormat($format, $dob);
        if ($date instanceof DateTimeImmutable) {
            return $date;
        }
    }

    try {
        return new DateTimeImmutable($dob);
    } catch (Exception $e) {
        return null;
    }
}

function age_from_dob(?string $dob): ?int
{
    $date = parse_dob($dob);
    if (!$date) {
        return null;
    }

    return (int) $date->diff(new DateTimeImmutable('today'))->y;
}

function current_member(): ?array
{
    if (!empty($_SESSION['admin_id']) || empty($_SESSION['member_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM members WHERE id = ?');
    $stmt->execute([(int) $_SESSION['member_id']]);
    $member = $stmt->fetch();

    return $member ?: null;
}

function require_member(): array
{
    session_enforce_single_account();
    $member = current_member();
    if (!$member || $member['status'] !== 'active' || !empty($member['deleted_at'])) {
        header('Location: /login.php');
        exit;
    }

    return $member;
}

function require_admin(): void
{
    session_enforce_single_account();
    if (empty($_SESSION['admin_id']) || !empty($_SESSION['member_id'])) {
        header('Location: /admin/login.php');
        exit;
    }
}

function require_admin_api(): void
{
    session_enforce_single_account();
    if (empty($_SESSION['admin_id']) || !empty($_SESSION['member_id'])) {
        json_response(['ok' => false, 'message' => 'Admin authentication required.'], 401);
    }
}

function require_member_api(): array
{
    session_enforce_single_account();
    $member = current_member();
    if (!$member || $member['status'] !== 'active' || !empty($member['deleted_at'])) {
        json_response(['ok' => false, 'message' => 'Member authentication required.'], 401);
    }

    return $member;
}

function find_member_by_fan(string $fan): ?array
{
    $stmt = db()->prepare('SELECT * FROM members WHERE fan = ?');
    $stmt->execute([$fan]);
    $member = $stmt->fetch();

    return $member ?: null;
}

function find_member_by_phone(string $phone): ?array
{
    $normalized = normalize_phone($phone);
    if ($normalized === '') {
        return null;
    }

    $matches = [];
    foreach (db()->query('SELECT * FROM members WHERE deleted_at IS NULL') as $member) {
        if (normalize_phone((string) ($member['phone'] ?? '')) === $normalized) {
            $matches[] = $member;
        }
    }

    return count($matches) === 1 ? $matches[0] : null;
}

function phone_is_registered(string $phone, ?int $exceptMemberId = null): bool
{
    $normalized = normalize_phone($phone);
    if ($normalized === '') {
        return false;
    }

    foreach (db()->query('SELECT id, phone FROM members WHERE deleted_at IS NULL') as $member) {
        if ($exceptMemberId !== null && (int) $member['id'] === $exceptMemberId) {
            continue;
        }
        if (normalize_phone((string) ($member['phone'] ?? '')) === $normalized) {
            return true;
        }
    }

    return false;
}

function save_member_photo(string $fan, ?string $photo): ?string
{
    if (!$photo) {
        return null;
    }

    if (preg_match('#^data:image/(\w+);base64,#', $photo, $matches)) {
        $photo = substr($photo, strpos($photo, ',') + 1);
    }

    $binary = base64_decode($photo, true);
    if ($binary === false || strlen($binary) < 32) {
        return null;
    }

    $relative = 'photos/' . $fan . '.jpg';
    $full = dirname(__DIR__) . '/data/' . $relative;
    file_put_contents($full, $binary);

    return $relative;
}
