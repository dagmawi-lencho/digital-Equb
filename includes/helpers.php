<?php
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
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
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
    if (empty($_SESSION['member_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT * FROM members WHERE id = ?');
    $stmt->execute([(int) $_SESSION['member_id']]);
    $member = $stmt->fetch();

    return $member ?: null;
}

function require_member(): array
{
    $member = current_member();
    if (!$member || $member['status'] !== 'active') {
        header('Location: login.php');
        exit;
    }

    return $member;
}

function require_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function find_member_by_fan(string $fan): ?array
{
    $stmt = db()->prepare('SELECT * FROM members WHERE fan = ?');
    $stmt->execute([$fan]);
    $member = $stmt->fetch();

    return $member ?: null;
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
