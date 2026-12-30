<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

function face_match_threshold(): float
{
    return 0.52;
}

function face_decode_data_url(string $dataUrl): ?string
{
    if (!preg_match('#^data:image/(jpeg|jpg|png|webp);base64,#i', $dataUrl)) {
        return null;
    }

    $binary = base64_decode(substr($dataUrl, strpos($dataUrl, ',') + 1), true);
    if ($binary === false || strlen($binary) < 800) {
        return null;
    }

    return $binary;
}

function face_profile_photo_binary(array $profile): ?string
{
    $photo = (string) ($profile['photo'] ?? '');
    if ($photo === '') {
        return null;
    }
    if (str_contains($photo, ',')) {
        $photo = substr($photo, strpos($photo, ',') + 1);
    }
    $binary = base64_decode($photo, true);

    return ($binary !== false && strlen($binary) > 800) ? $binary : null;
}

function face_temp_dir(): string
{
    $dir = dirname(__DIR__) . '/data/face-tmp';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    return $dir;
}

function face_write_temp(string $binary, string $suffix): string
{
    $path = face_temp_dir() . '/' . bin2hex(random_bytes(8)) . $suffix;
    file_put_contents($path, $binary);

    return $path;
}

function face_frames_differ(string $first, string $second): bool
{
    if ($first === $second) {
        return false;
    }

    $len = min(strlen($first), strlen($second), 4000);
    $diff = 0;
    for ($i = 0; $i < $len; $i += 17) {
        if ($first[$i] !== $second[$i]) {
            $diff++;
        }
    }

    return $diff >= 8;
}

function face_node_binary(): string
{
    if (PHP_OS_FAMILY === 'Windows') {
        return 'node';
    }

    foreach ([
        '/opt/alt/alt-nodejs22/root/usr/bin/node',
        '/opt/alt/alt-nodejs20/root/usr/bin/node',
        '/opt/alt/alt-nodejs18/root/usr/bin/node',
        '/usr/local/bin/node',
        '/usr/bin/node',
    ] as $candidate) {
        if (is_file($candidate) && is_executable($candidate)) {
            return $candidate;
        }
    }

    return 'node';
}

function face_run_matcher(string $faydaPath, string $livePath, string $blinkPath): array
{
    $script = dirname(__DIR__) . '/tools/face-verify/match.mjs';
    if (!is_file($script)) {
        return ['ok' => false, 'message' => 'Face matching is not installed on the server.'];
    }

    $node = face_node_binary();
    $cmd = escapeshellarg($node) . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($faydaPath) . ' ' . escapeshellarg($livePath) . ' ' . escapeshellarg($blinkPath);
    $output = [];
    $code = 0;
    exec($cmd . ' 2>&1', $output, $code);
    $json = null;
    for ($i = count($output) - 1; $i >= 0; $i--) {
        $line = trim((string) $output[$i]);
        if ($line !== '' && str_starts_with($line, '{')) {
            $decoded = json_decode($line, true);
            if (is_array($decoded)) {
                $json = $decoded;
                break;
            }
        }
    }
    if (!is_array($json)) {
        return ['ok' => false, 'message' => 'Face matching failed to start. Check that Node.js is available.'];
    }

    return $json;
}

function face_verify_registration(array $profile, string $liveFrame, string $blinkFrame, bool $livenessPassed): array
{
    if (!$livenessPassed) {
        return ['ok' => false, 'message' => 'Liveness check failed. Look at the camera and blink when asked.'];
    }

    $fayda = face_profile_photo_binary($profile);
    $live = face_decode_data_url($liveFrame);
    $blink = face_decode_data_url($blinkFrame);
    if ($fayda === null) {
        return ['ok' => false, 'message' => 'Fayda did not return a photograph, so face matching cannot continue.'];
    }
    if ($live === null || $blink === null) {
        return ['ok' => false, 'message' => 'Capture a live camera image and try again.'];
    }
    if (!face_frames_differ($live, $blink)) {
        return ['ok' => false, 'message' => 'The camera frames look identical. Use a live camera, then blink.'];
    }

    $faydaPath = face_write_temp($fayda, '.jpg');
    $livePath = face_write_temp($live, '.jpg');
    $blinkPath = face_write_temp($blink, '.jpg');

    try {
        $result = face_run_matcher($faydaPath, $livePath, $blinkPath);
    } finally {
        @unlink($faydaPath);
        @unlink($livePath);
        @unlink($blinkPath);
    }

    if (empty($result['ok'])) {
        return ['ok' => false, 'message' => (string) ($result['message'] ?? 'Face verification failed.')];
    }

    $distance = (float) ($result['distance'] ?? 1);
    if ($distance > face_match_threshold()) {
        return ['ok' => false, 'message' => 'The live face does not match the Fayda photograph. Try again in good light.', 'distance' => $distance];
    }

    $_SESSION['face_check'] = [
        'passed' => true,
        'distance' => $distance,
        'checked_at' => date('c'),
        'fan' => (string) ($profile['fan'] ?? ''),
    ];

    return [
        'ok' => true,
        'message' => 'Face verification passed.',
        'distance' => $distance,
    ];
}

function face_check_passed(array $profile): bool
{
    $check = $_SESSION['face_check'] ?? null;

    return is_array($check)
        && !empty($check['passed'])
        && (string) ($check['fan'] ?? '') === (string) ($profile['fan'] ?? '');
}
