<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

function dash_flash_html(): string
{
    $flash = flash_get();
    if (!$flash) {
        return '';
    }

    $type = $flash['type'] === 'error' ? 'error' : 'success';
    $role = $type === 'error' ? 'alert' : 'status';
    return '<p class="banner ' . h($type) . '" role="' . $role . '">' . h(t($flash['message'])) . '</p>';
}

function pager_html(array $pager, string $base): string
{
    if ($pager['pages'] <= 1) {
        return '';
    }

    $html = '<div class="pager">';
    if ($pager['page'] > 1) {
        $html .= '<a class="btn ghost" href="' . h($base . '&page=' . ($pager['page'] - 1)) . '">' . h(t('Previous')) . '</a>';
    }
    $html .= '<span class="muted">' . h(t('Page')) . ' ' . (int) $pager['page'] . ' ' . h(t('of')) . ' ' . (int) $pager['pages'] . '</span>';
    if ($pager['page'] < $pager['pages']) {
        $html .= '<a class="btn ghost" href="' . h($base . '&page=' . ($pager['page'] + 1)) . '">' . h(t('Next')) . '</a>';
    }
    $html .= '</div>';

    return $html;
}

function dash_nav_dropdown_html(string $label, array $links): string
{
    $open = false;
    foreach ($links as $link) {
        if (!empty($link['active'])) {
            $open = true;
            break;
        }
    }

    $html = '<details class="dash-drop"' . ($open ? ' open' : '') . '>';
    $html .= '<summary class="dash-group">' . h(t($label)) . '</summary>';
    $html .= '<div class="dash-drop-items">';
    foreach ($links as $link) {
        $html .= '<a class="nav-link' . (!empty($link['active']) ? ' active' : '') . '" href="' . h((string) $link['href']) . '">' . h(t((string) $link['text'])) . '</a>';
    }
    $html .= '</div></details>';

    return $html;
}

function equb_draw_spinner_html(array $equb, array $candidates, array $draws, bool $canSpin): string
{
    $completed = count($draws);
    $nextPayout = equb_next_payout_date($equb, $completed);
    $open = equb_payout_draw_open($equb, $completed);
    $latest = $draws ? $draws[array_key_last($draws)] : null;
    $names = array_map(static fn(array $row): string => (string) $row['full_name'], $candidates);
    if ($latest && !in_array((string) $latest['full_name'], $names, true)) {
        $names[] = (string) $latest['full_name'];
    }
    if (!$names) {
        $names = [t('Waiting for members')];
    }

    $payload = [
        'names' => array_values($names),
        'winner' => $latest ? (string) $latest['full_name'] : '',
        'canSpin' => $canSpin && $open && $candidates,
        'autoSpin' => $open && $candidates,
        'equbId' => (int) $equb['id'],
        'csrf' => csrf_token(),
    ];

    $html = '<section class="panel draw-panel equb-section" id="spin" data-draw-spinner="' . h(json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '{}') . '">';
    $html .= '<div class="draw-panel-head">';
    $html .= '<div><p class="ceremony-kicker">' . h(t('Spin')) . '</p><h2>' . h(t('Payout date draw spinner')) . '</h2>';
    $html .= '<p class="muted">' . h(t('Next payout date: {date}', ['date' => ui_date($nextPayout)])) . '';
    $html .= ' · ' . h(equb_draw_lock_reason($equb, $completed));
    $html .= '</p></div>';
    $html .= '<span class="badge ' . ($open ? 'active' : 'upcoming') . '">' . h($open ? t('Ready') : t('Scheduled')) . '</span>';
    $html .= '</div>';
    $html .= '<div class="draw-stage">';
    $html .= '<div class="draw-wheel" data-draw-wheel aria-hidden="true"><div class="draw-wheel-pointer"></div><div class="draw-wheel-disk" data-draw-disk></div><div class="draw-wheel-hub" data-draw-hub>' . h(t('Spin')) . '</div></div>';
    $html .= '<div class="draw-readout"><span class="muted">' . h(t('Current name')) . '</span><strong data-draw-name>' . h($latest['full_name'] ?? t('Ready to spin')) . '</strong>';
    $html .= '<p class="muted" data-draw-status>' . ($latest ? h(t('Last winner: {name} · {date}', ['name' => (string) $latest['full_name'], 'date' => ui_date((string) $latest['drawn_at'])])) : h(t('No winner has been drawn for this payout yet.'))) . '</p>';
    $html .= '<div class="quick-actions">';
    if ($canSpin) {
        $disabled = (!$open || !$candidates) ? ' disabled' : '';
        $html .= '<button class="btn" type="button" data-draw-spin' . $disabled . '>' . h(t('Spin and draw winner')) . '</button>';
        $html .= '<form method="post" class="draw-fallback-form" data-draw-form>';
        $html .= '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
        $html .= '<input type="hidden" name="action" value="draw_winner">';
        $html .= '<button class="btn secondary" type="submit" data-confirm="' . h(t('Draw the next Equb winner now? Members will receive an SMS.')) . '"' . $disabled . '>' . h(t('Draw without animation')) . '</button>';
        $html .= '</form>';
    } elseif ($latest) {
        $html .= '<button class="btn secondary" type="button" data-draw-replay>' . h(t('Replay draw spinner')) . '</button>';
    }
    $html .= '</div></div></div></section>';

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
        'Website Management' => [
            ['website.php', 'Landing Page', ['website.php']],
        ],
    ];

    $view = $_GET['view'] ?? '';
    $status = $_GET['status'] ?? '';
    $kind = $_GET['kind'] ?? '';
    $html = '<aside class="dash-sidebar">';
    $html .= '<button class="btn secondary sidebar-close" type="button" data-close-sidebar>' . h(t('Close')) . '</button>';
    $html .= '<a class="dash-brand" href="index.php"><img src="../picture/digital_equb_logo.png" alt=""><span>' . h(system_name()) . '</span></a>';
    $html .= lang_switcher_html();

    foreach ($groups as $label => $items) {
        $links = [];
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
            $links[] = ['href' => $href, 'text' => $text, 'active' => $active];
        }
        $html .= dash_nav_dropdown_html($label, $links);
    }

    $html .= '<a class="nav-link logout-link" href="logout.php">' . h(t('Log out')) . '</a></aside>';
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
            ['payout-account.php', 'Payout Account', $current === 'payout-account.php'],
            ['security.php', 'Security Settings', $current === 'security.php'],
        ]],
    ];

    $html = '<aside class="dash-sidebar">';
    $html .= '<button class="btn secondary sidebar-close" type="button" data-close-sidebar>' . h(t('Close')) . '</button>';
    $html .= '<a class="dash-brand" href="index.php"><img src="../picture/digital_equb_logo.png" alt=""><span>' . h(system_name()) . '</span></a>';
    $html .= lang_switcher_html();
    foreach ($items as [$label, $links]) {
        $mapped = [];
        foreach ($links as [$href, $text, $active]) {
            $mapped[] = ['href' => $href, 'text' => $text, 'active' => $active];
        }
        $html .= dash_nav_dropdown_html($label, $mapped);
    }
    $html .= '<a class="nav-link logout-link" href="../logout.php">' . h(t('Log out')) . '</a></aside>';
    return $html;
}

function dash_start(string $title, string $role, string $current): void
{
    $nav = $role === 'admin' ? admin_nav_html($current) : user_nav_html($current);
    $css = $role === 'admin' ? '../assets/dashboard.css' : '../assets/dashboard.css';
    echo '<!DOCTYPE html><html lang="' . h(app_lang()) . '"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . h(t($title)) . ' | ' . h(system_name()) . '</title>';
    echo favicon_tags('../');
    echo '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>';
    echo '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Noto+Sans+Ethiopic:wght@400;600;700&display=swap" rel="stylesheet">';
    echo '<link rel="stylesheet" href="' . h($css) . '?v=20261228c">';
    echo '</head><body class="dash-body dash-' . h($role) . ' lang-' . h(app_lang()) . '">';
    echo $nav;
    echo '<div class="dash-main"><header class="dash-topbar"><button class="btn secondary menu-btn" type="button" data-open-sidebar>' . h(t('Menu')) . '</button><strong>' . h(system_name()) . '</strong>' . lang_switcher_html() . '</header><main class="dash-content">';
    echo dash_flash_html();
    if ($role === 'user') {
        render_due_contribution_popups();
    }
}

function dash_end(bool $charts = false): void
{
    echo '</main></div>';
    if ($charts) {
        echo '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>';
    }
    $js = '../assets/dashboard.js';
    $role = !empty($_SESSION['admin_id']) ? 'admin' : (!empty($_SESSION['member_id']) ? 'member' : 'guest');
    echo '<script src="../session-sync.js"></script>';
    echo '<script>window.I18N=' . json_encode([
        'confirm' => t('Are you sure?'),
        'spinConfirm' => t('Spin the payout draw now? Members will receive an SMS with the winner.'),
        'telebirrRef' => t('Telebirr transaction number'),
        'cbeRef' => t('CBE receipt ID or receipt link'),
        'defaultRef' => t('Telebirr number or CBE receipt ID'),
        'sameFrequency' => t('Same as contribution frequency'),
        'waitingMembers' => t('Waiting for members'),
        'replayingDraw' => t('Replaying the payout draw spinner...'),
        'winnerLabel' => t('Winner: {name}'),
        'spinningDraw' => t('Spinning the payout draw...'),
        'drawFailed' => t('The draw could not be completed.'),
        'drawnForPayout' => t('{name} was drawn for this payout.'),
        'spinHub' => t('Spin'),
        'winHub' => t('Win'),
    ], JSON_UNESCAPED_UNICODE) . ';</script>';
    echo '<script src="' . h($js) . '?v=20261228c"></script>';
    echo '<script>window.digitalequbMarkSession?.(' . json_encode($role) . ');</script></body></html>';
}

function member_photo_url(array $member, string $prefix = '../'): string
{
    if (empty($member['photo_path'])) {
        return '';
    }

    return $prefix . 'photo.php?id=' . (int) $member['id'];
}
