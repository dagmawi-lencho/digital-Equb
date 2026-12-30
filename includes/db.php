<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dir = dirname(__DIR__) . '/data';
    foreach ([$dir, $dir . '/photos', $dir . '/sessions', $dir . '/equbs', $dir . '/branding', $dir . '/face-tmp'] as $folder) {
        if (!is_dir($folder)) {
            mkdir($folder, 0775, true);
        }
    }

    $pdo = new PDO('sqlite:' . $dir . '/digitalequb.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');

    return $pdo;
}

function db_has_column(string $table, string $column): bool
{
    foreach (db()->query('PRAGMA table_info(' . $table . ')') as $col) {
        if ($col['name'] === $column) {
            return true;
        }
    }

    return false;
}

function db_add_column(string $table, string $column, string $definition): void
{
    if (!db_has_column($table, $column)) {
        db()->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
    }
}

function db_init(): void
{
    $pdo = db();

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            value TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS members (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            fan TEXT NOT NULL UNIQUE,
            full_name TEXT NOT NULL,
            full_name_am TEXT,
            phone TEXT,
            address TEXT,
            dob TEXT,
            gender TEXT,
            photo_path TEXT,
            status TEXT NOT NULL DEFAULT 'active',
            created_at TEXT NOT NULL,
            last_login_at TEXT
        );
        CREATE TABLE IF NOT EXISTS equbs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            image_path TEXT,
            category TEXT,
            contribution_amount INTEGER NOT NULL,
            contribution_frequency TEXT NOT NULL,
            total_members INTEGER NOT NULL,
            start_date TEXT,
            end_date TEXT,
            payment_deadline TEXT,
            payout_frequency TEXT,
            min_members INTEGER,
            max_members INTEGER,
            rules TEXT,
            late_policy TEXT,
            status TEXT NOT NULL DEFAULT 'upcoming',
            inactive_reason TEXT,
            cancel_reason TEXT,
            canceled_at TEXT,
            canceled_by TEXT,
            completed_at TEXT,
            created_at TEXT NOT NULL,
            updated_at TEXT
        );
        CREATE TABLE IF NOT EXISTS equb_members (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            equb_id INTEGER NOT NULL,
            member_id INTEGER NOT NULL,
            status TEXT NOT NULL DEFAULT 'joined',
            joined_at TEXT NOT NULL,
            UNIQUE(equb_id, member_id),
            FOREIGN KEY (equb_id) REFERENCES equbs(id),
            FOREIGN KEY (member_id) REFERENCES members(id)
        );
        CREATE TABLE IF NOT EXISTS transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            txn_code TEXT NOT NULL UNIQUE,
            member_id INTEGER,
            equb_id INTEGER,
            type TEXT NOT NULL,
            amount INTEGER NOT NULL,
            payment_method TEXT,
            reference_no TEXT,
            status TEXT NOT NULL DEFAULT 'pending',
            notes TEXT,
            related_txn_id INTEGER,
            idempotency_key TEXT UNIQUE,
            created_at TEXT NOT NULL,
            updated_at TEXT,
            FOREIGN KEY (member_id) REFERENCES members(id),
            FOREIGN KEY (equb_id) REFERENCES equbs(id)
        );
        CREATE TABLE IF NOT EXISTS accounts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            kind TEXT NOT NULL,
            account_name TEXT NOT NULL,
            institution TEXT,
            account_number TEXT,
            holder_name TEXT,
            provider TEXT,
            integration_status TEXT NOT NULL DEFAULT 'not_connected',
            status TEXT NOT NULL DEFAULT 'active',
            is_default INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS integrations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            provider TEXT NOT NULL,
            category TEXT NOT NULL,
            base_url TEXT,
            client_id TEXT,
            client_secret TEXT,
            api_key TEXT,
            environment TEXT NOT NULL DEFAULT 'sandbox',
            status TEXT NOT NULL DEFAULT 'inactive',
            last_verified_at TEXT,
            last_success_at TEXT,
            created_at TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS audit_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            actor_type TEXT NOT NULL,
            actor_id INTEGER,
            action TEXT NOT NULL,
            entity_type TEXT,
            entity_id INTEGER,
            details TEXT,
            created_at TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS login_history (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            actor_type TEXT NOT NULL,
            actor_id INTEGER,
            identifier TEXT,
            success INTEGER NOT NULL,
            ip_address TEXT,
            user_agent TEXT,
            created_at TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS activity_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            member_id INTEGER,
            action TEXT NOT NULL,
            details TEXT,
            created_at TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS sms_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            member_id INTEGER,
            phone TEXT,
            event TEXT NOT NULL,
            message TEXT NOT NULL,
            status TEXT NOT NULL,
            detail TEXT,
            created_at TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS equb_draws (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            equb_id INTEGER NOT NULL,
            member_id INTEGER NOT NULL,
            drawn_at TEXT NOT NULL,
            drawn_by TEXT,
            UNIQUE(equb_id, member_id),
            FOREIGN KEY (equb_id) REFERENCES equbs(id),
            FOREIGN KEY (member_id) REFERENCES members(id)
        );
    ");

    db_add_column('members', 'email', 'TEXT');
    db_add_column('members', 'is_vip', 'INTEGER NOT NULL DEFAULT 0');
    db_add_column('members', 'vip_since', 'TEXT');
    db_add_column('members', 'deleted_at', 'TEXT');
    db_add_column('members', 'deleted_by', 'TEXT');
    db_add_column('members', 'delete_reason', 'TEXT');
    db_add_column('members', 'fayda_verified_at', 'TEXT');
    db_add_column('members', 'face_verified_at', 'TEXT');
    db_add_column('members', 'face_match_score', 'TEXT');
    db_add_column('members', 'password_hash', 'TEXT');
    db_add_column('members', 'payout_method', 'TEXT');
    db_add_column('members', 'payout_account', 'TEXT');
    db_add_column('members', 'payout_holder', 'TEXT');
    db_add_column('members', 'payout_saved_at', 'TEXT');
    db_add_column('members', 'celebration_seen_draw_id', 'INTEGER NOT NULL DEFAULT 0');
    db_add_column('equb_draws', 'claimed_at', 'TEXT');
    db_add_column('equbs', 'opened_with_joined', 'INTEGER NOT NULL DEFAULT 0');
    db_add_column('admins', 'last_login_at', 'TEXT');
    db_add_column('equbs', 'late_fee_type', "TEXT NOT NULL DEFAULT 'fixed'");
    db_add_column('equbs', 'late_fee_value', 'INTEGER NOT NULL DEFAULT 0');
    db_add_column('equbs', 'commission_type', "TEXT NOT NULL DEFAULT 'fixed'");
    db_add_column('equbs', 'commission_value', 'INTEGER NOT NULL DEFAULT 0');
    db_add_column('equbs', 'is_public', 'INTEGER NOT NULL DEFAULT 1');
    db_add_column('equbs', 'description', 'TEXT');
    db_add_column('equbs', 'image_path', 'TEXT');
    db_add_column('equbs', 'category', 'TEXT');
    db_add_column('equbs', 'max_members', 'INTEGER');
    db_add_column('equbs', 'payout_date', 'TEXT');
    db_add_column('members', 'member_code', 'TEXT');
    db_add_column('equbs', 'equb_code', 'TEXT');
    backfill_public_codes();
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_members_member_code ON members(member_code)');
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_equbs_equb_code ON equbs(equb_code)');

    $pdo->exec("UPDATE members SET fayda_verified_at = created_at WHERE fayda_verified_at IS NULL AND photo_path IS NOT NULL AND photo_path != ''");

    $defaults = [
        'fayda_api_base' => 'https://verify.benstark.site',
        'fayda_api_key' => '',
        'verify_et_api_base' => 'https://verify.et',
        'verify_et_api_key' => '',
        'verify_et_webhook_secret' => '',
        'geezsms_api_base' => 'https://api.geezsms.com/api/v1',
        'geezsms_token' => '',
        'geezsms_shortcode_id' => '',
        'demo_mode' => '0',
        'min_age' => '18',
        'system_name' => 'Digital Equb',
        'system_description' => 'Traditional group savings, organized online.',
        'support_email' => 'info@digitalequb.com',
        'support_phone' => '+251 9XX XXX XXX',
        'business_address' => 'Wachemo University, Hossana, Ethiopia',
        'website_url' => '',
        'currency' => 'ETB',
        'timezone' => 'Africa/Addis_Ababa',
        'language' => 'en',
        'notify_email' => '1',
        'notify_sms' => '1',
        'notify_payment' => '1',
        'notify_equb' => '1',
        'notify_deadline' => '1',
        'notify_payout' => '1',
        'session_timeout_minutes' => '120',
        'password_min_length' => '8',
    ];

    $insert = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');
    foreach ($defaults as $key => $value) {
        $insert->execute([$key, $value]);
    }

    $adminCount = (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($adminCount === 0) {
        $stmt = $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)');
        $stmt->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT)]);
    }

    $fayda = $pdo->query("SELECT id FROM integrations WHERE provider = 'fayda'")->fetch();
    if (!$fayda) {
        $stmt = $pdo->prepare('INSERT INTO integrations (name, provider, category, base_url, api_key, environment, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            'Fayda Verification',
            'fayda',
            'identity',
            setting('fayda_api_base', 'https://verify.benstark.site'),
            setting('fayda_api_key', ''),
            'production',
            setting('fayda_api_key') ? 'active' : 'inactive',
            date('c'),
        ]);
    }

    $verifyEt = $pdo->query("SELECT id FROM integrations WHERE provider = 'verify_et'")->fetch();
    if (!$verifyEt) {
        $stmt = $pdo->prepare('INSERT INTO integrations (name, provider, category, base_url, api_key, environment, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            'Verify.ET Payments',
            'verify_et',
            'payment',
            setting('verify_et_api_base', 'https://verify.et'),
            setting('verify_et_api_key', ''),
            'production',
            setting('verify_et_api_key') ? 'active' : 'inactive',
            date('c'),
        ]);
    }

    $geez = $pdo->query("SELECT id FROM integrations WHERE provider = 'geezsms'")->fetch();
    if (!$geez) {
        $stmt = $pdo->prepare('INSERT INTO integrations (name, provider, category, base_url, api_key, environment, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            'GeezSMS',
            'geezsms',
            'sms',
            setting('geezsms_api_base', 'https://api.geezsms.com/api/v1'),
            setting('geezsms_token', ''),
            'production',
            setting('geezsms_token') ? 'active' : 'inactive',
            date('c'),
        ]);
    }

    foreach ([['Telebirr', 'telebirr'], ['CBE Birr', 'cbe_birr']] as [$label, $provider]) {
        $exists = $pdo->prepare('SELECT id FROM integrations WHERE provider = ?');
        $exists->execute([$provider]);
        if (!$exists->fetch()) {
            $stmt = $pdo->prepare('INSERT INTO integrations (name, provider, category, environment, status, created_at) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$label, $provider, 'payment', 'sandbox', 'inactive', date('c')]);
        }
    }

    $paying = $pdo->query("SELECT institution, provider, account_name FROM accounts WHERE kind = 'paying'")->fetchAll();
    $hasTelebirr = false;
    $hasCbe = false;
    foreach ($paying as $account) {
        $haystack = strtolower(($account['institution'] ?? '') . ' ' . ($account['provider'] ?? '') . ' ' . ($account['account_name'] ?? ''));
        if (str_contains($haystack, 'tele')) {
            $hasTelebirr = true;
        }
        if (str_contains($haystack, 'cbe') || str_contains($haystack, 'commercial')) {
            $hasCbe = true;
        }
    }
    $insertAccount = $pdo->prepare('INSERT INTO accounts (kind, account_name, institution, account_number, holder_name, provider, integration_status, status, is_default, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$hasTelebirr) {
        $insertAccount->execute(['paying', 'Telebirr Collection', 'Telebirr', '0911000000', 'Digital Equb', 'Telebirr', 'not_connected', 'active', 0, date('c')]);
    }
    if (!$hasCbe) {
        $insertAccount->execute(['paying', 'CBE Collection', 'CBE', '1000123456789', 'Digital Equb', 'CBE', 'not_connected', 'active', 0, date('c')]);
    }
}

function setting(string $key, ?string $default = null): ?string
{
    $stmt = db()->prepare('SELECT value FROM settings WHERE key = ?');
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();

    return $value === false ? $default : (string) $value;
}

function set_setting(string $key, string $value): void
{
    $stmt = db()->prepare('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    $stmt->execute([$key, $value]);
}
