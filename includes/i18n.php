<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

function app_languages(): array
{
    return [
        'en' => 'English',
        'am' => 'አማርኛ',
        'om' => 'Afaan Oromoo',
    ];
}

function app_normalize_lang(string $lang): string
{
    $lang = strtolower(trim($lang));
    return match ($lang) {
        'am', 'amh', 'amharic', 'amarinya' => 'am',
        'om', 'or', 'orm', 'oro', 'oromo', 'oromigna', 'oromiffa', 'afaan' => 'om',
        default => 'en',
    };
}

function app_lang(): string
{
    static $resolved = null;
    if (is_string($resolved)) {
        return $resolved;
    }

    $requested = (string) ($_GET['lang'] ?? '');
    if ($requested !== '' && isset(app_languages()[app_normalize_lang($requested)])) {
        $resolved = app_normalize_lang($requested);
        $_SESSION['ui_lang'] = $resolved;
        setcookie('ui_lang', $resolved, [
            'expires' => time() + 60 * 60 * 24 * 365,
            'path' => '/',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        return $resolved;
    }

    $stored = (string) ($_SESSION['ui_lang'] ?? $_COOKIE['ui_lang'] ?? '');
    if ($stored === '' && function_exists('setting')) {
        $stored = (string) setting('language', 'en');
    }
    $resolved = app_normalize_lang($stored);
    $_SESSION['ui_lang'] = $resolved;

    return $resolved;
}

function i18n_catalog(string $lang): array
{
    static $cache = [];
    if (isset($cache[$lang])) {
        return $cache[$lang];
    }
    if ($lang === 'en') {
        return $cache[$lang] = [];
    }
    $file = __DIR__ . '/lang/' . $lang . '.php';
    $catalog = is_file($file) ? require $file : [];
    return $cache[$lang] = is_array($catalog) ? $catalog : [];
}

function t(string $text, array $replace = []): string
{
    $catalog = i18n_catalog(app_lang());
    $translated = (string) ($catalog[$text] ?? $text);
    foreach ($replace as $key => $value) {
        $translated = str_replace('{' . $key . '}', (string) $value, $translated);
    }

    return $translated;
}

function th(string $text, array $replace = []): string
{
    return h(t($text, $replace));
}

function t_status(?string $value): string
{
    $key = strtolower(trim((string) $value));
    $labels = [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'upcoming' => 'Upcoming',
        'completed' => 'Completed',
        'canceled' => 'Canceled',
        'cancelled' => 'Canceled',
        'pending' => 'Pending',
        'processing' => 'Processing',
        'successful' => 'Successful',
        'failed' => 'Failed',
        'reversed' => 'Reversed',
        'refunded' => 'Refunded',
        'deleted' => 'Deleted',
        'verified' => 'Verified',
        'joined' => 'Joined',
        'vip' => 'VIP',
        'regular' => 'Regular',
        'contribution' => 'Contribution',
        'payout' => 'Payout',
        'refund' => 'Refund',
        'deposit' => 'Deposit',
        'withdrawal' => 'Withdrawal',
        'fee' => 'Fee',
        'adjustment' => 'Adjustment',
        'fixed' => 'Fixed',
        'percent' => 'Percent',
        'admin' => 'Admin',
        'member' => 'Member',
        'success' => 'Success',
        'yes' => 'Yes',
        'no' => 'No',
    ];

    return t($labels[$key] ?? ucfirst($key));
}

function t_action(?string $value): string
{
    $key = strtolower(trim((string) $value));
    $labels = [
        'admin_login' => 'Admin login',
        'admin_logout' => 'Admin logout',
        'equb_created' => 'Equb created',
        'equb_updated' => 'Equb updated',
        'equb_activated' => 'Equb activated',
        'equb_paused' => 'Equb paused',
        'equb_canceled' => 'Equb canceled',
        'equb_completed' => 'Equb completed',
        'equb_member_added' => 'Equb member added',
        'equb_draw' => 'Equb draw',
        'equb_opened_joined' => 'Equb opened with joined members',
        'equb_payout_claimed' => 'Equb payout claimed',
        'member_status' => 'Member status',
        'member_vip' => 'Member VIP',
        'member_deleted' => 'Member deleted',
        'member_restored' => 'Member restored',
        'member_purged' => 'Member permanently deleted',
        'member_updated' => 'Member updated',
        'member_created' => 'Member created',
        'member_registered' => 'Member registered',
        'account_updated' => 'Account updated',
        'account_status' => 'Account status',
        'account_default' => 'Default account',
        'account_created' => 'Account created',
        'website_published' => 'Website published',
        'website_draft_saved' => 'Website draft saved',
        'integration_saved' => 'Integration saved',
        'integration_status' => 'Integration status',
        'admin_password_changed' => 'Admin password changed',
        'security_policy_updated' => 'Security policy updated',
        'sms_deadline_reminders' => 'SMS deadline reminders',
        'notification_settings' => 'Notification settings',
        'settings_updated' => 'Settings updated',
        'transaction_created' => 'Transaction created',
        'transaction_status' => 'Transaction status',
        'export' => 'Export',
        'profile_update' => 'Profile update',
        'password_set' => 'Password set',
        'login' => 'Login',
        'register' => 'Register',
        'join_equb' => 'Join Equb',
        'payout_account' => 'Payout account',
    ];

    return t($labels[$key] ?? str_replace('_', ' ', $key));
}

function lang_href(string $code): string
{
    $query = $_GET;
    $query['lang'] = $code;
    $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '');
    if ($path === '') {
        $path = (string) ($_SERVER['PHP_SELF'] ?? '');
    }

    return $path . '?' . http_build_query($query);
}

function lang_switcher_html(): string
{
    $html = '<nav class="lang-switch" aria-label="' . h(t('Language')) . '">';
    foreach (app_languages() as $code => $label) {
        $html .= '<a class="lang-link' . (app_lang() === $code ? ' is-active' : '') . '" href="' . h(lang_href($code)) . '" lang="' . h($code) . '">' . h($label) . '</a>';
    }
    $html .= '</nav>';

    return $html;
}

function i18n_js_map(array $keys): array
{
    $map = [];
    foreach ($keys as $key) {
        $map[$key] = t($key);
    }

    return $map;
}

function auth_i18n_script(): string
{
    $keys = [
        'Unexpected server response.',
        'OTP sent.',
        'Enter a valid Ethiopian phone number.',
        'Could not send OTP.',
        'Resend OTP',
        'Resend OTP in {seconds}s',
        'Could not resend OTP.',
        'Enter your 16-digit Fayda FAN.',
        'Please agree to the Terms and Privacy Policy.',
        'Enter the 6-digit OTP.',
        'OTP verification failed.',
        'Review your Fayda details, then confirm.',
        'Could not create the account.',
        'Not provided',
        'Face verification library failed to load. Refresh the page and try again.',
        'Camera preview did not start. Open this page in Chrome or Safari and try again.',
        'This browser cannot open the camera. Open the page in Chrome or Safari.',
        'Opening the secure camera page...',
        'Tap Start camera and allow access when asked.',
        'Take a photo with your phone camera. First with eyes open, then with eyes closed.',
        'Take open-eye photo',
        'Take closed-eye photo',
        'No photo was taken. Try again.',
        'Could not read that photo. Take another one.',
        'No face found in that photo. Take a clearer selfie in good light.',
        'Keep your eyes open in the first photo.',
        'Close both eyes in the second photo.',
        'Use the phone camera to take two selfies: eyes open, then eyes closed.',
        'Move closer. Fill the oval with your face.',
        'Move back a little so your whole face fits.',
        'Center your face inside the oval.',
        'Perfect. Hold still.',
        'Face check cancelled.',
        'Need more light',
        'The camera image is too dark. Face a light and keep the lens uncovered.',
        'Position your face',
        'Look at the camera and place your face inside the oval.',
        'Adjust your position',
        'Hold still',
        'Face found. Keep looking at the camera.',
        'Could not lock onto your face. Use good light and keep your face inside the oval.',
        'Look at the camera',
        'Keep your eyes open.',
        'Keep your face in view',
        'Place your face inside the oval and keep your eyes open.',
        'Close your eyes',
        'Close both eyes and hold them closed.',
        'Place your face inside the oval, then close your eyes.',
        'Eyes closed',
        'Good. Keep them closed for a moment.',
        'Open your eyes',
        'Now open your eyes and look at the camera.',
        'Look at the camera and open your eyes.',
        'Liveness confirmed',
        'Hold still while we capture your face.',
        'Turn your head',
        'Slowly turn your head to one side, then look back at the camera.',
        'Turn your head slowly, then look back at the camera.',
        'Look back',
        'Good. Now look straight at the camera.',
        'Slowly turn your head to one side.',
        'No face detected. Look at the camera in good light and keep your face inside the oval.',
        'Liveness check did not finish. Close your eyes and hold, or turn your head slowly, then try again.',
        'Try another check',
        'Eye close was not detected. Turn your head slowly instead.',
        'Starting camera',
        'Allow camera access when asked.',
        'Verifying',
        'Matching your live face with the Fayda photograph. This can take about 30 seconds.',
        'Face captured. Matching with your Fayda photograph...',
        'Face verification failed.',
        'Face verification passed. Review your Fayda details, then confirm.',
        'Allow camera access to complete face verification.',
        'Could not open the camera. Close other apps using it and try again.',
        'Try again',
        'Start camera and verify face',
        'Face verification',
        'We will guide you through a live camera check.',
        'Fayda OTP verified. Follow the on-screen steps to verify your face.',
        'If the camera stays black, open this page in Chrome or Safari.',
    ];

    return '<script>window.I18N=' . json_encode(i18n_js_map($keys), JSON_UNESCAPED_UNICODE) . ';</script>';
}
