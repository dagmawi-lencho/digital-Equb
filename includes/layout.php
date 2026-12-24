<?php
declare(strict_types=1);

function dash_flash_html(): string
{
    $flash = flash_get();
    if (!$flash) {
        return '';
    }

    $type = $flash['type'] === 'error' ? 'error' : 'success';
    $role = $type === 'error' ? 'alert' : 'status';
    return '<p class="banner ' . h($type) . '" role="' . $role . '">' . h($flash['message']) . '</p>';
}

function pager_html(array $pager, string $base): string
{
    if ($pager['pages'] <= 1) {
        return '';
    }

    $html = '<div class="pager">';
    if ($pager['page'] > 1) {
        $html .= '<a class="btn ghost" href="' . h($base . '&page=' . ($pager['page'] - 1)) . '">Previous</a>';
    }
    $html .= '<span class="muted">Page ' . (int) $pager['page'] . ' of ' . (int) $pager['pages'] . '</span>';
    if ($pager['page'] < $pager['pages']) {
        $html .= '<a class="btn ghost" href="' . h($base . '&page=' . ($pager['page'] + 1)) . '">Next</a>';
    }
    $html .= '</div>';

    return $html;
}

function admin_nav_html(string $current): string
{
    $groups = [
        'Overview' => [
            ['index.php', 'Overview', ['index.php']],
        ],
        'Member Management' => [
            ['members.php?view=active', 'Active Members', ['members.php', 'member.php', 'member-edit.php', 'member-add.php']],
            ['members.php?view=inactive', 'Inactive Members', []],
            ['members.php?view=vip', 'VIP Members', []],
            ['members.php?view=deleted', 'Deleted Members', []],
        ],
        'Equb Management' => [
            ['equb-create.php', 'Create Equb', ['equb-create.php']],
            ['equbs.php?status=active', 'Active Equbs', ['equbs.php', 'equb.php']],
            ['equbs.php?status=upcoming', 'Upcoming Equbs', []],
            ['equbs.php?status=inactive', 'Inactive Equbs', []],
            ['equbs.php?status=completed', 'Completed Equbs', []],
            ['equbs.php?status=canceled', 'Canceled Equbs', []],
        ],
        'Transactions' => [
            ['transactions.php', 'Transaction Management', ['transactions.php', 'transaction.php']],
        ],
        'Account Management' => [
            ['accounts.php?kind=paying', 'Paying Accounts', ['accounts.php', 'account.php']],
            ['accounts.php?kind=payout', 'Payout Accounts', []],
        ],
        'Settings' => [
            ['settings.php', 'General Settings', ['settings.php']],
            ['integrations.php', 'API Integrations', ['integrations.php']],
            ['security.php', 'Security', ['security.php']],
            ['notifications.php', 'Notifications', ['notifications.php']],
            ['reports.php', 'Reports', ['reports.php']],
        ],
    ];

    $view = $_GET['view'] ?? '';
    $status = $_GET['status'] ?? '';
    $kind = $_GET['kind'] ?? '';
    $html = '<aside class="dash-sidebar">';
    $html .= '<button class="btn secondary sidebar-close" type="button" data-close-sidebar>Close</button>';
    $html .= '<a class="dash-brand" href="index.php"><img src="../picture/digital_equb_logo.png" alt=""><span>' . h(system_name()) . '</span></a>';

    foreach ($groups as $label => $items) {
        $html .= '<div class="dash-group">' . h($label) . '</div>';
        foreach ($items as [$href, $text, $scripts]) {
            $active = in_array($current, $scripts, true);
            if ($current === 'members.php' && str_contains($href, 'view=' . $view)) {
                $active = true;
            }
            if ($current === 'equbs.php' && str_contains($href, 'status=' . $status)) {
                $active = true;
            }
            if ($current === 'accounts.php' && str_contains($href, 'kind=' . $kind)) {
                $active = true;
            }
            if ($current === 'index.php' && $href === 'index.php') {
                $active = true;
            }
            $html .= '<a class="nav-link' . ($active ? ' active' : '') . '" href="' . h($href) . '">' . h($text) . '</a>';
        }
    }

    $html .= '<a class="nav-link logout-link" href="logout.php">Log out</a></aside>';
    return $html;
}

function user_nav_html(string $current): string
{
    $status = $_GET['status'] ?? '';
    $items = [
        ['Overview', [['index.php', 'Overview', $current === 'index.php']]],
        ['My Equbs', [
            ['equbs.php?status=active', 'Active Equbs', $current === 'equbs.php' && $status === 'active'],
            ['equbs.php?status=joined', 'Joined Equbs', $current === 'equbs.php' && ($status === 'joined' || $status === '')],
            ['equbs.php?status=completed', 'Completed Equbs', $current === 'equbs.php' && $status === 'completed'],
            ['equbs.php?status=canceled', 'Canceled Equbs', $current === 'equbs.php' && $status === 'canceled'],
        ]],
        ['Account', [
            ['transactions.php', 'Transactions', in_array($current, ['transactions.php', 'transaction.php'], true)],
            ['profile.php', 'My Profile', $current === 'profile.php'],
            ['security.php', 'Security Settings', $current === 'security.php'],
        ]],
    ];

    $html = '<aside class="dash-sidebar">';
    $html .= '<button class="btn secondary sidebar-close" type="button" data-close-sidebar>Close</button>';
    $html .= '<a class="dash-brand" href="index.php"><img src="../picture/digital_equb_logo.png" alt=""><span>' . h(system_name()) . '</span></a>';
    foreach ($items as [$label, $links]) {
        $html .= '<div class="dash-group">' . h($label) . '</div>';
        foreach ($links as [$href, $text, $active]) {
            $html .= '<a class="nav-link' . ($active ? ' active' : '') . '" href="' . h($href) . '">' . h($text) . '</a>';
        }
    }
    $html .= '<a class="nav-link logout-link" href="../logout.php">Log out</a></aside>';
    return $html;
}

function dash_start(string $title, string $role, string $current): void
{
    $nav = $role === 'admin' ? admin_nav_html($current) : user_nav_html($current);
    $css = $role === 'admin' ? '../assets/dashboard.css' : '../assets/dashboard.css';
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . h($title) . ' | ' . h(system_name()) . '</title>';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="' . h($css) . '">';
    echo '</head><body class="dash-body dash-' . h($role) . '">';
    echo $nav;
    echo '<div class="dash-main"><header class="dash-topbar"><button class="btn secondary menu-btn" type="button" data-open-sidebar>Menu</button><strong>' . h(system_name()) . '</strong><span></span></header><main class="dash-content">';
    echo dash_flash_html();
}

function dash_end(bool $charts = false): void
{
    echo '</main></div>';
    if ($charts) {
        echo '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>';
    }
    $js = '../assets/dashboard.js';
    echo '<script src="' . h($js) . '"></script></body></html>';
}

function member_photo_url(array $member, string $prefix = '../'): string
{
    if (empty($member['photo_path'])) {
        return '';
    }

    return $prefix . 'photo.php?id=' . (int) $member['id'];
}
