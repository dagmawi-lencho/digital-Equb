<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

function website_default_config(): array
{
    return [
        'general' => [
            'website_name' => 'Digital Equb',
            'website_description' => 'Traditional group savings, organized online.',
            'language' => 'en',
            'website_available' => '1',
            'maintenance_mode' => '0',
            'announcement' => '',
            'announcement_visible' => '0',
        ],
        'hero' => [
            'visible' => '1',
            'eyebrow' => "Ethiopia's group savings, online",
            'headline' => "Save together.\nGrow together.",
            'subtitle' => 'Join trusted Equb circles with Fayda identity and local payments.',
            'description' => 'Digital Equb helps you join trusted savings groups, pay contributions with Telebirr or CBE, and follow every round until payout.',
            'hero_image' => '',
            'background_image' => '',
            'cta_text' => 'Start saving',
            'cta_url' => 'register.php',
            'secondary_text' => 'Browse groups',
            'secondary_url' => '#groups',
            'show_eyebrow' => '1',
            'show_headline' => '1',
            'show_subtitle' => '1',
            'show_description' => '1',
            'show_cta' => '1',
            'show_secondary' => '1',
            'show_image' => '1',
            'trust_items' => "Fayda identity check\nTelebirr and CBE payments\nClear contribution history",
        ],
        'about' => [
            'visible' => '1',
            'eyebrow' => 'About Digital Equb',
            'title' => 'Traditional Equb, organized for everyday life',
            'description' => 'Digital Equb is a web platform that makes group saving easier. Explore available groups, track contributions, and follow payouts without chasing paper records or scattered messages.',
            'introduction' => 'Digital Equb brings Ethiopia\'s traditional savings culture onto a secure digital platform.',
            'mission' => 'Make group saving clear, trusted, and easy to follow from any phone or computer.',
            'vision' => 'Every savings circle can keep its records, payments, and payouts in one place.',
            'values' => "Trust through Fayda identity\nClear contribution history\nLocal payment methods",
            'image' => '',
        ],
        'services' => [
            [
                'id' => 'svc-identity',
                'name' => 'Fayda identity check',
                'description' => 'Accounts are tied to Fayda identity so groups know who is saving with them.',
                'image' => '',
                'enabled' => '1',
                'order' => 1,
            ],
            [
                'id' => 'svc-payments',
                'name' => 'Local payment methods',
                'description' => 'Contribute with Telebirr or Commercial Bank of Ethiopia, then track each payment.',
                'image' => '',
                'enabled' => '1',
                'order' => 2,
            ],
            [
                'id' => 'svc-dashboard',
                'name' => 'One place for your Equb',
                'description' => 'See groups, members, and contribution status from a single dashboard after you join.',
                'image' => '',
                'enabled' => '1',
                'order' => 3,
            ],
        ],
        'how' => [
            'visible' => '1',
            'eyebrow' => 'How it works',
            'title' => 'Four steps from signup to payout',
            'description' => 'Follow these steps to get started with Digital Equb.',
            'steps' => [
                ['title' => 'Create an account', 'description' => 'Enter your 16-digit Fayda FAN, confirm the OTP, and we will fill in your details.', 'image' => 'picture/1_create_account.png'],
                ['title' => 'Join a group', 'description' => 'Browse available Equb groups and request a place. An administrator reviews each request.', 'image' => 'picture/2_join_group.png'],
                ['title' => 'Make contributions', 'description' => 'Pay with a supported method and keep every contribution recorded against your group.', 'image' => 'picture/3_contribute.png'],
                ['title' => 'Follow the journey', 'description' => 'Watch group progress, winner selection, and payout updates until your round is complete.', 'image' => 'picture/4_follow_journey.png'],
            ],
        ],
        'equbs' => [
            'visible' => '1',
            'title' => 'Find a group that matches your pace',
            'subtitle' => 'Explore groups',
            'description' => 'These groups are open for joining from the Equbs managed in the admin dashboard.',
            'categories' => '',
            'limit' => '6',
            'show_upcoming' => '1',
            'show_active' => '1',
            'cta_text' => 'Join group',
            'cta_url' => 'register.php',
        ],
        'payments' => [
            'visible' => '0',
            'eyebrow' => 'Payments',
            'title' => 'Contribute with methods you already use',
            'description' => 'Pay your Equb contributions through Telebirr or Commercial Bank of Ethiopia.',
            'telebirr_title' => 'Telebirr',
            'telebirr_description' => 'Mobile money for quick contribution payments.',
            'cbe_title' => 'Commercial Bank of Ethiopia',
            'cbe_description' => 'Bank transfer support for CBE account holders.',
        ],
        'why' => [
            'visible' => '1',
            'eyebrow' => 'Why Digital Equb',
            'title' => 'A calmer way to keep a savings circle',
            'items' => [
                ['title' => 'Easy access', 'description' => 'Join and manage Equb activity from your phone or computer.'],
                ['title' => 'Organized savings', 'description' => 'Keep contributions and payment records in one history.'],
                ['title' => 'Transparency', 'description' => 'Follow group activity, winner selection, and payouts as they happen.'],
                ['title' => 'Save time', 'description' => 'Handle Equb tasks from anywhere, without waiting for an in-person meeting.'],
            ],
        ],
        'faq' => [
            'visible' => '1',
            'eyebrow' => 'FAQ',
            'title' => 'Questions people ask before joining',
            'items' => [
                ['question' => 'What is Digital Equb?', 'answer' => 'Digital Equb is a web platform that helps people join and manage group savings online.'],
                ['question' => 'How can I join an Equb group?', 'answer' => 'Register with your Fayda FAN, then log in with your phone number and OTP. Explore available groups and request to join.'],
                ['question' => 'How do I make my contributions?', 'answer' => 'You can contribute with the supported payment methods on the platform: Telebirr and CBE.'],
                ['question' => 'How is the winner selected?', 'answer' => "The winner is selected through the platform's digital selection process."],
                ['question' => 'What happens if I miss a payment?', 'answer' => 'Members receive a one-day grace period after the payment deadline. A late fee of 100 ETB applies during this period.'],
                ['question' => 'How do I receive my payout?', 'answer' => "The administrator processes the winner's payout through the supported payment methods."],
            ],
        ],
        'nav' => [
            'links' => "Home|#home\nAbout|#about\nHow it works|#how-it-works\nGroups|#groups\nFAQ|#faq\nContact|#contact",
        ],
        'contact' => [
            'visible' => '1',
            'eyebrow' => 'Contact',
            'title' => 'Need help getting started?',
            'description' => 'Reach the Digital Equb team with questions about accounts, groups, or payments.',
            'phone' => '+251 9XX XXX XXX',
            'email' => 'info@digitalequb.com',
            'address' => 'Wachemo University, Hossana, Ethiopia',
            'telegram' => '',
            'facebook' => '',
            'instagram' => '',
            'other_social' => '',
        ],
        'map' => [
            'visible' => '1',
            'address' => 'Wachemo University, Hossana, Ethiopia',
            'latitude' => '7.5500',
            'longitude' => '37.8500',
            'embed_url' => 'https://maps.google.com/maps?q=Wachemo%20University%2C%20Hossana%2C%20Ethiopia&z=15&output=embed',
        ],
        'branding' => [
            'brand_name' => 'Digital Equb',
            'tagline' => 'Save together, grow together.',
            'logo' => 'picture/digital_equb_logo.png',
            'footer_logo' => 'picture/digital_equb_logo.png',
            'logo_light' => 'picture/digital_equb_logo.png',
            'logo_dark' => 'picture/digital_equb_logo.png',
            'favicon' => 'favicon.ico',
            'theme_color' => '#0a4d3b',
        ],
        'footer' => [
            'visible' => '1',
            'description' => "Bringing Ethiopia's traditional savings culture onto a digital platform.",
            'background' => '#062e23',
            'quick_title' => 'Quick links',
            'legal_title' => 'Legal',
            'account_title' => 'Account',
            'quick_links' => "Home|#home\nAbout|#about\nHow it works|#how-it-works\nExplore groups|#groups",
            'service_links' => "Terms and Conditions|term.html\nPrivacy Policy|privacy.html",
        ],
        'copyright' => [
            'text' => 'Digital Equb. All rights reserved.',
            'auto_year' => '1',
            'year' => date('Y'),
            'statement' => '',
        ],
        'seo' => [
            'title' => 'Digital Equb | Save together, grow together',
            'description' => "Digital Equb brings Ethiopia's traditional group savings online. Join a group, contribute securely, and follow every payout in one place.",
            'keywords' => 'Digital Equb, Equb, Ethiopia, savings, Telebirr, CBE',
            'og_title' => 'Digital Equb',
            'og_description' => 'Save together, grow together.',
            'og_image' => 'picture/digital_equb_logo.png',
            'canonical' => '',
        ],
    ];
}

function website_decode(?string $json): array
{
    $data = json_decode((string) $json, true);
    return is_array($data) ? website_merge_config(website_default_config(), $data) : website_default_config();
}

function website_merge_config(array $base, array $overlay): array
{
    foreach ($overlay as $key => $value) {
        if (is_array($value) && isset($base[$key]) && is_array($base[$key]) && website_is_assoc($base[$key])) {
            $base[$key] = website_merge_config($base[$key], $value);
        } else {
            $base[$key] = $value;
        }
    }

    return $base;
}

function website_is_assoc(array $value): bool
{
    return $value !== [] && array_keys($value) !== range(0, count($value) - 1);
}

function website_ensure_defaults(): void
{
    if (!setting('website_published')) {
        $json = json_encode(website_default_config(), JSON_UNESCAPED_UNICODE);
        set_setting('website_published', $json ?: '{}');
        set_setting('website_draft', $json ?: '{}');
        set_setting('website_published_at', date('c'));
    }
    if (!setting('website_draft')) {
        set_setting('website_draft', (string) setting('website_published', '{}'));
    }
}

function website_published(): array
{
    website_ensure_defaults();
    return website_decode(setting('website_published'));
}

function website_draft(): array
{
    website_ensure_defaults();
    return website_decode(setting('website_draft'));
}

function website_save_draft(array $config): void
{
    set_setting('website_draft', json_encode(website_merge_config(website_default_config(), $config), JSON_UNESCAPED_UNICODE) ?: '{}');
    set_setting('website_draft_saved_at', date('c'));
}

function website_publish(): void
{
    $draft = website_draft();
    set_setting('website_published', json_encode($draft, JSON_UNESCAPED_UNICODE) ?: '{}');
    set_setting('website_published_at', date('c'));
}

function website_flag(array $section, string $key, string $default = '1'): bool
{
    return (($section[$key] ?? $default) === '1');
}

function website_asset_url(?string $path, string $fallback = ''): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return $fallback;
    }
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, 'picture/') || str_starts_with($path, 'favicon') || str_starts_with($path, 'apple-')) {
        return $path;
    }
    if (str_starts_with($path, 'branding/') || str_starts_with($path, 'website/')) {
        return 'branding.php?f=' . rawurlencode($path);
    }

    return $path;
}

function website_public_equbs(?array $config = null): array
{
    $config = $config ?? website_published();
    $equb = $config['equbs'] ?? [];
    $statuses = [];
    if (website_flag($equb, 'show_upcoming')) {
        $statuses[] = 'upcoming';
    }
    if (website_flag($equb, 'show_active')) {
        $statuses[] = 'active';
    }
    if (!$statuses) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($statuses), '?'));
    $sql = "SELECT id, equb_code, name, description, image_path, category, contribution_amount, contribution_frequency, total_members, max_members, start_date, end_date, status
            FROM equbs
            WHERE is_public = 1 AND status IN ($placeholders)";
    $params = $statuses;
    $categories = array_values(array_filter(array_map('trim', explode(',', (string) ($equb['categories'] ?? '')))));
    if ($categories) {
        $sql .= ' AND category IN (' . implode(',', array_fill(0, count($categories), '?')) . ')';
        $params = array_merge($params, $categories);
    }
    $sql .= ' ORDER BY CASE status WHEN \'active\' THEN 0 ELSE 1 END, start_date ASC, id ASC';
    $limit = max(1, min(24, (int) ($equb['limit'] ?? 6)));

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $joined = equb_member_count((int) $row['id']);
        $capacity = (int) ($row['max_members'] ?: $row['total_members']);
        $placesLeft = max(0, $capacity - $joined);
        if ($placesLeft < 1) {
            continue;
        }
        $rows[] = [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'description' => (string) ($row['description'] ?? ''),
            'category' => (string) ($row['category'] ?? ''),
            'contribution_amount' => money_format_minor((int) $row['contribution_amount']),
            'contribution_frequency' => equb_frequency_label((string) $row['contribution_frequency']),
            'members_joined' => $joined,
            'member_capacity' => $capacity,
            'places_left' => $placesLeft,
            'start_date' => (string) ($row['start_date'] ?? ''),
            'end_date' => (string) ($row['end_date'] ?? ''),
            'status' => (string) $row['status'],
            'image' => !empty($row['image_path']) ? 'equb-image.php?id=' . rawurlencode(equb_public_id($row)) : '',
        ];
        if (count($rows) >= $limit) {
            break;
        }
    }

    return $rows;
}

function website_join_url(array $session, string $fallback = 'login.php'): string
{
    if (($session['role'] ?? '') === 'member') {
        return 'app/equbs.php?status=joined';
    }
    if (($session['role'] ?? '') === 'admin') {
        return 'admin/equbs.php?status=active';
    }

    return $fallback;
}

function website_session_payload(): array
{
    session_enforce_single_account();
    if (!empty($_SESSION['admin_id'])) {
        return ['authenticated' => true, 'role' => 'admin', 'dashboard' => 'admin/index.php', 'label' => 'Admin dashboard'];
    }
    $member = current_member();
    if ($member && ($member['status'] ?? '') === 'active' && empty($member['deleted_at'])) {
        return ['authenticated' => true, 'role' => 'member', 'dashboard' => 'app/index.php', 'label' => 'Dashboard'];
    }

    return ['authenticated' => false, 'role' => null, 'dashboard' => null, 'label' => null];
}

function website_upload(string $field, string $basename): ?string
{
    if (empty($_FILES[$field]['tmp_name']) || !is_uploaded_file($_FILES[$field]['tmp_name'])) {
        return null;
    }
    if ((int) ($_FILES[$field]['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('Images must be 2 MB or smaller.');
    }

    $ext = strtolower(pathinfo((string) $_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'ico', 'svg'], true)) {
        throw new RuntimeException('Use a JPG, PNG, WEBP, ICO, or SVG image.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($_FILES[$field]['tmp_name']);
    $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/x-icon', 'image/vnd.microsoft.icon', 'image/svg+xml', 'image/svg'];
    if (!in_array($mime, $allowed, true) && $ext !== 'svg') {
        throw new RuntimeException('The uploaded file is not a supported image.');
    }

    $dir = dirname(__DIR__) . '/data/branding';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $relative = 'branding/' . $basename . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], dirname(__DIR__) . '/data/' . $relative)) {
        throw new RuntimeException('Could not save the uploaded image.');
    }

    return $relative;
}

function favicon_tags(string $prefix = ''): string
{
    $config = website_published();
    $theme = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($config['branding']['theme_color'] ?? '')) ? $config['branding']['theme_color'] : '#0a4d3b';
    $favicon = website_asset_url($config['branding']['favicon'] ?? '', $prefix . 'favicon.ico');
    if ($prefix !== '' && !preg_match('#^https?://#i', $favicon) && !str_starts_with($favicon, $prefix) && !str_starts_with($favicon, 'branding.php')) {
        $favicon = $prefix . ltrim($favicon, '/');
    }

    return '<link rel="icon" href="' . h($favicon) . '" sizes="any">'
        . '<link rel="icon" type="image/png" sizes="32x32" href="' . h($prefix) . 'favicon-32.png">'
        . '<link rel="icon" type="image/svg+xml" href="' . h($prefix) . 'favicon.svg">'
        . '<link rel="apple-touch-icon" href="' . h($prefix) . 'apple-touch-icon.png">'
        . '<meta name="theme-color" content="' . h($theme) . '">';
}

function session_enforce_single_account(): void
{
    if (!empty($_SESSION['admin_id']) && !empty($_SESSION['member_id'])) {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}

function session_login_admin(int $adminId): void
{
    unset($_SESSION['member_id'], $_SESSION['otp_flow'], $_SESSION['pending_profile'], $_SESSION['face_check']);
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['account_role'] = 'admin';
    $_SESSION['last_activity'] = time();
}

function session_login_member(int $memberId): void
{
    unset($_SESSION['admin_id'], $_SESSION['otp_flow'], $_SESSION['pending_profile'], $_SESSION['face_check']);
    session_regenerate_id(true);
    $_SESSION['member_id'] = $memberId;
    $_SESSION['account_role'] = 'member';
    $_SESSION['last_activity'] = time();
}

function session_logout_all(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
        session_destroy();
    }
}

function website_lines(string $value): array
{
    $rows = [];
    foreach (preg_split('/\r\n|\n|\r/', $value) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        [$label, $href] = array_pad(explode('|', $line, 2), 2, '#');
        $rows[] = ['label' => trim($label), 'href' => trim($href) ?: '#'];
    }

    return $rows;
}

function website_safe_url(string $url, string $fallback = '#'): string
{
    $url = trim($url);
    if ($url === '') {
        return $fallback;
    }
    if (str_starts_with($url, '#') || preg_match('#^[a-z0-9_./?=&%-]+$#i', $url) || preg_match('#^https://#i', $url) || str_starts_with($url, 'mailto:') || str_starts_with($url, 'tel:')) {
        return $url;
    }

    return $fallback;
}

function website_map_embed(array $map): string
{
    $embed = trim((string) ($map['embed_url'] ?? ''));
    if ($embed !== '' && preg_match('#^https://(maps\.google\.com|www\.google\.com)/#i', $embed)) {
        return $embed;
    }
    $lat = (string) ($map['latitude'] ?? '');
    $lng = (string) ($map['longitude'] ?? '');
    if (is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180) {
        return 'https://maps.google.com/maps?q=' . rawurlencode($lat . ',' . $lng) . '&z=15&output=embed';
    }
    $address = trim((string) ($map['address'] ?? ''));
    if ($address !== '') {
        return 'https://maps.google.com/maps?q=' . rawurlencode($address) . '&z=15&output=embed';
    }

    return '';
}

function website_map_link(array $map): string
{
    $lat = (string) ($map['latitude'] ?? '');
    $lng = (string) ($map['longitude'] ?? '');
    if (is_numeric($lat) && is_numeric($lng) && abs((float) $lat) <= 90 && abs((float) $lng) <= 180) {
        return 'https://www.google.com/maps?q=' . rawurlencode($lat . ',' . $lng);
    }
    $address = trim((string) ($map['address'] ?? ''));
    if ($address !== '') {
        return 'https://www.google.com/maps?q=' . rawurlencode($address);
    }

    return '';
}

function website_list(array $config, string $section, string $key): array
{
    $items = $config[$section][$key] ?? [];
    return is_array($items) ? array_values($items) : [];
}
