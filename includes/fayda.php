<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

function fayda_request(string $path, array $payload): array
{
    $base = rtrim((string) setting('fayda_api_base', 'https://verify.benstark.site'), '/');
    $key = trim((string) setting('fayda_api_key', ''));

    if ($key === '') {
        return ['ok' => false, 'message' => 'Fayda API key is missing. Add it in admin settings.'];
    }

    $ch = curl_init($base . $path);
    $curlOptions = [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'X-API-Key: ' . $key,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];

    $caBundle = dirname(__DIR__) . '/cacert.pem';
    if (is_file($caBundle)) {
        $curlOptions[CURLOPT_CAINFO] = $caBundle;
    }

    curl_setopt_array($ch, $curlOptions);

    $body = curl_exec($ch);
    $error = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        return ['ok' => false, 'message' => 'Could not reach the Fayda service. ' . $error];
    }

    $json = json_decode($body, true);
    if (!is_array($json)) {
        return ['ok' => false, 'message' => 'Fayda service returned an unexpected response.', 'status' => $status, 'raw' => $body];
    }

    $json['_status'] = $status;
    $json['_ok'] = $status >= 200 && $status < 300;
    return $json;
}

function fayda_value($source, array $keys)
{
    if (!is_array($source)) {
        return null;
    }

    foreach ($keys as $key) {
        if (array_key_exists($key, $source) && $source[$key] !== '' && $source[$key] !== null) {
            return $source[$key];
        }
    }

    foreach ($source as $value) {
        if (is_array($value)) {
            $found = fayda_value($value, $keys);
            if ($found !== null && $found !== '') {
                return $found;
            }
        }
    }

    return null;
}

function fayda_text($value, string $language = 'eng'): string
{
    if (is_string($value) || is_numeric($value)) {
        return trim((string) $value);
    }

    if (!is_array($value)) {
        return '';
    }

    if (isset($value['value'])) {
        return trim((string) $value['value']);
    }

    foreach ($value as $item) {
        if (is_array($item) && (($item['language'] ?? '') === $language) && isset($item['value'])) {
            return trim((string) $item['value']);
        }
    }

    foreach ($value as $item) {
        $text = fayda_text($item, $language);
        if ($text !== '') {
            return $text;
        }
    }

    return '';
}

function fayda_session_id(array $response): string
{
    $id = fayda_value($response, ['sessionId', 'session_id', 'transactionId', 'transaction_id']);
    return is_string($id) || is_numeric($id) ? (string) $id : '';
}

function fayda_public_message(string $message, string $fallback): string
{
    $message = trim($message);
    if ($message === '') {
        return $fallback;
    }

    if (preg_match('#/api/v\d+/|proceed to /api|dispatched to the registered phone#i', $message)) {
        return $fallback;
    }

    return $message;
}

function fayda_error_message(array $response, string $fallback): string
{
    $message = fayda_value($response, ['message', 'error', 'errorMessage', 'detail']);
    if (is_string($message) && $message !== '') {
        return fayda_public_message($message, $fallback);
    }

    return $fallback;
}

function fayda_normalize_profile(array $response, string $fan): array
{
    $name = fayda_text(fayda_value($response, ['fullName', 'full_name', 'name', 'englishName', 'fullNameEnglish']));
    $nameAm = fayda_text(fayda_value($response, ['fullNameAmharic', 'amharicName', 'nameAm']), 'amh');
    if ($nameAm === '') {
        $nameAm = fayda_text(fayda_value($response, ['fullName', 'name']), 'amh');
        if ($nameAm === $name) {
            $nameAm = '';
        }
    }

    $addressParts = [];
    foreach (['address', 'fullAddress', 'region', 'zone', 'woreda', 'kebele', 'city'] as $key) {
        $part = fayda_text(fayda_value($response, [$key]));
        if ($part !== '' && !in_array($part, $addressParts, true)) {
            $addressParts[] = $part;
        }
    }

    $photo = fayda_value($response, ['photo', 'picture', 'profilePicture', 'profile_picture', 'photoBase64', 'image']);
    if (is_array($photo)) {
        $photo = fayda_text($photo);
    }

    $dob = fayda_text(fayda_value($response, ['dateOfBirth', 'dob', 'birthDate', 'birth_date', 'date_of_birth']));
    $parsedDob = parse_dob($dob);

    return [
        'fan' => $fan,
        'full_name' => $name !== '' ? $name : 'Fayda member',
        'full_name_am' => $nameAm,
        'phone' => fayda_text(fayda_value($response, ['phone', 'phoneNumber', 'phone_number', 'mobile', 'mobileNumber'])),
        'address' => implode(', ', $addressParts),
        'dob' => $parsedDob ? $parsedDob->format('Y-m-d') : $dob,
        'gender' => fayda_text(fayda_value($response, ['gender', 'sex'])),
        'photo' => is_string($photo) ? $photo : '',
        'age' => age_from_dob($dob),
    ];
}

function fayda_demo_profile(string $fan): array
{
    $underage = $fan === '1111111111111111';

    return [
        'fan' => $fan,
        'full_name' => $underage ? 'Demo Underage User' : 'Demo Fayda Member',
        'full_name_am' => $underage ? 'ዲሞ ተጠቃሚ' : 'ዲሞ አባል',
        'phone' => '0912345678',
        'address' => 'Hossana, Central Ethiopia',
        'dob' => $underage ? '2012-01-01' : '1998-04-12',
        'gender' => 'Male',
        'photo' => '',
        'age' => $underage ? 14 : 28,
    ];
}

function fayda_start_session(string $fan): array
{
    if (setting('demo_mode') === '1') {
        return [
            'ok' => true,
            'session_id' => 'sess_demo_' . $fan,
            'message' => 'Demo OTP sent. Use 123456.',
        ];
    }

    $response = fayda_request('/api/v1/session', ['individualId' => $fan]);
    $sessionId = fayda_session_id($response);

    if (empty($response['_ok']) || $sessionId === '') {
        return ['ok' => false, 'message' => fayda_error_message($response, 'Could not send OTP. Check the FAN and API settings.')];
    }

    return [
        'ok' => true,
        'session_id' => $sessionId,
        'message' => 'OTP sent.',
    ];
}

function fayda_verify_session(string $sessionId, string $otp, string $fan): array
{
    if (setting('demo_mode') === '1') {
        if ($otp !== '123456') {
            return ['ok' => false, 'message' => 'Invalid demo OTP. Use 123456.'];
        }

        return ['ok' => true, 'profile' => fayda_demo_profile($fan)];
    }

    $response = fayda_request('/api/v1/verify', [
        'sessionId' => $sessionId,
        'otp' => $otp,
    ]);

    if (empty($response['_ok'])) {
        return ['ok' => false, 'message' => fayda_error_message($response, 'OTP verification failed.')];
    }

    $profile = fayda_normalize_profile($response, $fan);
    if ($profile['full_name'] === '' || $profile['full_name'] === 'Fayda member') {
        $maybeName = fayda_text(fayda_value($response, ['fullName', 'name']));
        if ($maybeName !== '') {
            $profile['full_name'] = $maybeName;
        }
    }

    return ['ok' => true, 'profile' => $profile, 'raw' => $response];
}
