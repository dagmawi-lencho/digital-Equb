<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$preview = isset($_GET['preview']) && !empty($_SESSION['admin_id']);
$config = $preview ? website_draft() : website_published();
$session = website_session_payload();
$equbs = website_public_equbs($config);
$brand = $config['branding'];
$seo = $config['seo'];
$general = $config['general'];
$hero = $config['hero'];
$about = $config['about'];
$equbSection = $config['equbs'];
$contact = $config['contact'];
$map = $config['map'];
$footer = $config['footer'];
$copyright = $config['copyright'];
$nav = $config['nav'] ?? [];
$payments = $config['payments'] ?? [];
$theme = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($brand['theme_color'] ?? '')) ? $brand['theme_color'] : '#0a4d3b';
$trustItems = array_values(array_filter(array_map('trim', preg_split('/\r\n|\n|\r/', (string) ($hero['trust_items'] ?? '')) ?: [])));
$logo = website_asset_url($brand['logo'] ?? '', 'picture/digital_equb_logo.png');
$footerLogo = website_asset_url($brand['footer_logo'] ?? '', $logo);
$heroImage = website_asset_url($hero['hero_image'] ?? '', '');
$featured = $equbs[0] ?? null;
$joinUrl = website_join_url($session, website_safe_url($equbSection['cta_url'] ?? '', 'login.php'));
$year = website_flag($copyright, 'auto_year') ? date('Y') : (string) ($copyright['year'] ?: date('Y'));
$copyrightText = trim((string) ($copyright['statement'] ?? ''));
if ($copyrightText === '') {
    $copyrightText = '© ' . $year . ' ' . trim((string) ($copyright['text'] ?? 'Digital Equb. All rights reserved.'));
}
$services = $config['services'] ?? [];
usort($services, static fn($a, $b) => ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0)));
$services = array_values(array_filter($services, static fn($service) => (($service['enabled'] ?? '1') === '1')));
$mapEmbed = website_map_embed($map);
$mapLink = website_map_link($map);
$unavailable = !$preview && (!website_flag($general, 'website_available') || website_flag($general, 'maintenance_mode', '0'));

if ($unavailable) {
    http_response_code(503);
}
?>
<!DOCTYPE html>
<html lang="<?= h($general['language'] ?: 'en') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($seo['title'] ?: 'Digital Equb') ?></title>
    <meta name="description" content="<?= h($seo['description'] ?? '') ?>">
    <meta name="keywords" content="<?= h($seo['keywords'] ?? '') ?>">
    <meta property="og:title" content="<?= h($seo['og_title'] ?? '') ?>">
    <meta property="og:description" content="<?= h($seo['og_description'] ?? '') ?>">
    <?php if (!empty($seo['og_image'])): ?><meta property="og:image" content="<?= h(website_asset_url($seo['og_image'])) ?>"><?php endif; ?>
    <?php if (!empty($seo['canonical'])): ?><link rel="canonical" href="<?= h($seo['canonical']) ?>"><?php endif; ?>
    <?= favicon_tags() ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style1.css?v=20261225i">
    <style>:root { --green-800: <?= h($theme) ?>; --green-900: <?= h($theme) ?>; }</style>
    <script src="script.js" defer></script>
    <script src="session-sync.js" defer></script>
    <script src="landing.js?v=20261225f" defer></script>
</head>
<body data-preview="<?= $preview ? '1' : '0' ?>">
    <a class="skip-link" href="#main">Skip to content</a>
    <?php if ($preview): ?><p class="preview-banner">Previewing draft landing page content. Visitors still see the published version.</p><?php endif; ?>
    <?php if (website_flag($general, 'announcement_visible', '0') && trim((string) $general['announcement']) !== ''): ?>
        <p class="announce-banner"><?= h($general['announcement']) ?></p>
    <?php endif; ?>

    <header class="site-header" id="siteHeader">
        <nav class="navbar" aria-label="Primary">
            <a class="logo" href="index.php">
                <img src="<?= h($logo) ?>" alt="<?= h($brand['brand_name'] ?: 'Digital Equb') ?>">
            </a>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="siteNav" aria-label="Open menu">
                <span></span><span></span><span></span>
            </button>
            <div class="nav-panel" id="siteNav">
                <ul class="nav-links">
                    <?php foreach (website_lines((string) ($nav['links'] ?? '')) as $link): ?>
                        <li><a href="<?= h(website_safe_url($link['href'])) ?>"><?= h($link['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <div class="nav-buttons" id="publicAuthNav" data-auth-nav>
                    <?php if (!empty($session['authenticated'])): ?>
                        <a href="<?= h($session['dashboard']) ?>" class="register-btn"><?= h($session['label']) ?></a>
                    <?php else: ?>
                        <a href="login.php" class="login-btn">Log in</a>
                        <a href="register.php" class="register-btn">Create account</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <main id="main">
        <?php if ($unavailable): ?>
            <section class="hero" id="home">
                <div class="hero-content">
                    <p class="eyebrow">Digital Equb</p>
                    <h1>We will be back shortly.</h1>
                    <p class="hero-lead">The public website is temporarily unavailable. Please check again later.</p>
                </div>
            </section>
        <?php else: ?>
            <?php if (website_flag($hero, 'visible')): ?>
            <section class="hero" id="home" <?php if (!empty($hero['background_image'])): ?>style="background-image:linear-gradient(rgba(4,31,24,.55),rgba(4,31,24,.55)),url('<?= h(website_asset_url($hero['background_image'])) ?>')"<?php endif; ?>>
                <div class="hero-content">
                    <?php if (website_flag($hero, 'show_eyebrow') && $hero['eyebrow'] !== ''): ?><p class="eyebrow"><?= h($hero['eyebrow']) ?></p><?php endif; ?>
                    <?php if (website_flag($hero, 'show_headline')): ?><h1><?= nl2br(h($hero['headline'])) ?></h1><?php endif; ?>
                    <?php if (website_flag($hero, 'show_subtitle') && $hero['subtitle'] !== ''): ?><p class="hero-lead"><?= h($hero['subtitle']) ?></p><?php endif; ?>
                    <?php if (website_flag($hero, 'show_description')): ?><p class="hero-lead"><?= h($hero['description']) ?></p><?php endif; ?>
                    <div class="hero-buttons">
                        <?php if (website_flag($hero, 'show_cta')): ?><a href="<?= h(website_safe_url($hero['cta_url'], 'register.php')) ?>" class="get-started-btn"><?= h($hero['cta_text']) ?></a><?php endif; ?>
                        <?php if (website_flag($hero, 'show_secondary')): ?><a href="<?= h(website_safe_url($hero['secondary_url'], '#groups')) ?>" class="explore-btn"><?= h($hero['secondary_text']) ?></a><?php endif; ?>
                    </div>
                    <?php if ($trustItems): ?>
                    <ul class="hero-trust">
                        <?php foreach ($trustItems as $item): ?><li><?= h($item) ?></li><?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
                <?php if (website_flag($hero, 'show_image')): ?>
                <aside class="hero-panel" aria-label="Featured Equb">
                    <?php if ($heroImage !== ''): ?>
                        <img class="hero-visual" src="<?= h($heroImage) ?>" alt="">
                    <?php elseif ($featured): ?>
                        <?php $featuredFill = $featured['member_capacity'] > 0 ? (int) round(($featured['members_joined'] / $featured['member_capacity']) * 100) : 0; ?>
                        <div class="preview-card">
                            <div class="preview-top">
                                <span class="badge">Open group</span>
                                <span class="preview-freq"><?= h($featured['contribution_frequency']) ?></span>
                            </div>
                            <h2><?= h($featured['name']) ?></h2>
                            <p class="preview-amount"><?= h($featured['contribution_amount']) ?> <span>/ contribution</span></p>
                            <div class="progress-meta">
                                <span><?= (int) $featured['members_joined'] ?> of <?= (int) $featured['member_capacity'] ?> members</span>
                                <span><?= (int) $featured['places_left'] ?> <?= (int) $featured['places_left'] === 1 ? 'place' : 'places' ?> left</span>
                            </div>
                            <div class="progress-track" aria-hidden="true"><span style="width: <?= $featuredFill ?>%"></span></div>
                            <div class="preview-stats">
                                <div>
                                    <strong><?= h($featured['start_date'] ?: 'TBA') ?></strong>
                                    <span>Start date</span>
                                </div>
                                <div>
                                    <strong><?= h(ucfirst($featured['status'])) ?></strong>
                                    <span>Ready for joining</span>
                                </div>
                            </div>
                            <a href="<?= h($joinUrl) ?>" class="get-started-btn preview-cta">Join this group</a>
                        </div>
                    <?php else: ?>
                        <div class="preview-card">
                            <h2>No groups ready to join</h2>
                            <p>Open Equbs from the admin dashboard will appear here when they still have places left.</p>
                        </div>
                    <?php endif; ?>
                </aside>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <?php if (website_flag($about, 'visible')): ?>
            <section class="about" id="about">
                <div class="section-heading">
                    <p class="eyebrow"><?= h($about['eyebrow']) ?></p>
                    <h2><?= h($about['title']) ?></h2>
                    <p><?= h($about['description']) ?></p>
                </div>
                <?php if (!empty($about['introduction']) || !empty($about['mission']) || !empty($about['vision'])): ?>
                <div class="about-copy">
                    <?php if ($about['introduction'] !== ''): ?><p><?= h($about['introduction']) ?></p><?php endif; ?>
                    <?php if ($about['mission'] !== ''): ?><p><strong>Mission.</strong> <?= h($about['mission']) ?></p><?php endif; ?>
                    <?php if ($about['vision'] !== ''): ?><p><strong>Vision.</strong> <?= h($about['vision']) ?></p><?php endif; ?>
                    <?php if ($about['values'] !== ''): ?><p><strong>Values.</strong> <?= nl2br(h($about['values'])) ?></p><?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($about['image'])): ?><img class="about-image" src="<?= h(website_asset_url($about['image'])) ?>" alt=""><?php endif; ?>
                <div class="about-grid">
                    <?php foreach ($services as $index => $service): ?>
                    <article class="about-card">
                        <?php if (!empty($service['image'])): ?>
                            <img src="<?= h(website_asset_url($service['image'])) ?>" alt="">
                        <?php else: ?>
                            <span class="about-icon" aria-hidden="true"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <?php endif; ?>
                        <h3><?= h($service['name'] ?? '') ?></h3>
                        <p><?= h($service['description'] ?? '') ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php if (website_flag($config['how'] ?? [], 'visible')): $how = $config['how']; ?>
            <section class="how-it-works" id="how-it-works">
                <div class="section-heading">
                    <p class="eyebrow"><?= h($how['eyebrow']) ?></p>
                    <h2><?= h($how['title']) ?></h2>
                    <p><?= h($how['description']) ?></p>
                </div>
                <div class="steps-container">
                    <?php foreach (website_list($config, 'how', 'steps') as $index => $step): ?>
                    <article class="step-card">
                        <?php if (!empty($step['image'])): ?><img src="<?= h(website_asset_url($step['image'])) ?>" alt=""><?php endif; ?>
                        <p class="step-number">Step <?= (int) ($index + 1) ?></p>
                        <h3><?= h($step['title'] ?? '') ?></h3>
                        <p><?= h($step['description'] ?? '') ?></p>
                    </article>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php if (website_flag($equbSection, 'visible')): ?>
            <section class="groups" id="groups">
                <div class="section-heading">
                    <p class="eyebrow"><?= h($equbSection['subtitle']) ?></p>
                    <h2><?= h($equbSection['title']) ?></h2>
                    <p><?= h($equbSection['description']) ?></p>
                </div>
                <div class="groups-container" id="equbCards">
                    <?php if (!$equbs): ?>
                        <article class="group-card empty-card">
                            <h3>No groups ready to join</h3>
                            <p>When an administrator opens an Equb that still has places left, it will appear here.</p>
                        </article>
                    <?php endif; ?>
                    <?php foreach ($equbs as $equb): ?>
                        <?php $fill = $equb['member_capacity'] > 0 ? (int) round(($equb['members_joined'] / $equb['member_capacity']) * 100) : 0; ?>
                        <article class="group-card">
                            <?php if ($equb['image'] !== ''): ?><img class="group-image" src="<?= h($equb['image']) ?>" alt=""><?php endif; ?>
                            <div class="group-top">
                                <span class="badge"><?= h($equb['contribution_frequency']) ?></span>
                                <span class="places"><?= (int) $equb['places_left'] ?> <?= (int) $equb['places_left'] === 1 ? 'place' : 'places' ?> left</span>
                            </div>
                            <h3><?= h($equb['name']) ?></h3>
                            <?php if ($equb['description'] !== ''): ?><p><?= h($equb['description']) ?></p><?php endif; ?>
                            <p class="group-amount"><?= h($equb['contribution_amount']) ?></p>
                            <p class="group-caption">per contribution · <?= h(ucfirst($equb['status'])) ?></p>
                            <div class="progress-meta">
                                <span>Members</span>
                                <span><?= (int) $equb['members_joined'] ?> / <?= (int) $equb['member_capacity'] ?></span>
                            </div>
                            <div class="progress-track" aria-hidden="true"><span style="width: <?= $fill ?>%"></span></div>
                            <p class="group-dates"><?= h($equb['start_date'] ?: 'Start date TBA') ?><?= $equb['end_date'] ? ' → ' . h($equb['end_date']) : '' ?></p>
                            <a href="<?= h($joinUrl) ?>" class="join-btn"><?= h($equbSection['cta_text'] ?: 'Join group') ?></a>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php if (website_flag($payments, 'visible', '0')): ?>
            <section class="payment-methods" id="payments">
                <div class="section-heading">
                    <p class="eyebrow"><?= h($payments['eyebrow'] ?? 'Payments') ?></p>
                    <h2><?= h($payments['title'] ?? '') ?></h2>
                    <p><?= h($payments['description'] ?? '') ?></p>
                </div>
                <div class="payment-container">
                    <article class="payment-card">
                        <div class="payment-image"><img src="picture/telebirr-logo.png" alt="<?= h($payments['telebirr_title'] ?? 'Telebirr') ?>"></div>
                        <h3><?= h($payments['telebirr_title'] ?? 'Telebirr') ?></h3>
                        <p><?= h($payments['telebirr_description'] ?? '') ?></p>
                    </article>
                    <article class="payment-card">
                        <div class="payment-image"><img src="picture/cbe-logo.png" alt="<?= h($payments['cbe_title'] ?? 'Commercial Bank of Ethiopia') ?>"></div>
                        <h3><?= h($payments['cbe_title'] ?? 'Commercial Bank of Ethiopia') ?></h3>
                        <p><?= h($payments['cbe_description'] ?? '') ?></p>
                    </article>
                </div>
            </section>
            <?php endif; ?>

            <?php if (website_flag($config['why'] ?? [], 'visible')): $why = $config['why']; ?>
            <section class="why-choose" id="why-choose">
                <div class="section-heading">
                    <p class="eyebrow"><?= h($why['eyebrow']) ?></p>
                    <h2><?= h($why['title']) ?></h2>
                </div>
                <div class="benefits-container">
                    <?php foreach (website_list($config, 'why', 'items') as $item): ?>
                    <article class="benefit-card"><h3><?= h($item['title'] ?? '') ?></h3><p><?= h($item['description'] ?? '') ?></p></article>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php if (website_flag($config['faq'] ?? [], 'visible')): $faq = $config['faq']; ?>
            <section class="faq" id="faq">
                <div class="section-heading">
                    <p class="eyebrow"><?= h($faq['eyebrow']) ?></p>
                    <h2><?= h($faq['title']) ?></h2>
                </div>
                <div class="faq-container">
                    <?php foreach (website_list($config, 'faq', 'items') as $item): ?>
                    <details class="faq-item"><summary><?= h($item['question'] ?? '') ?></summary><p><?= h($item['answer'] ?? '') ?></p></details>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php if (website_flag($contact, 'visible')): ?>
            <section class="contact" id="contact">
                <div class="section-heading">
                    <p class="eyebrow"><?= h($contact['eyebrow'] ?? 'Contact') ?></p>
                    <h2><?= h($contact['title']) ?></h2>
                    <p><?= h($contact['description']) ?></p>
                </div>
                <div class="contact-container">
                    <article class="contact-item"><h3>Email</h3><p><a href="mailto:<?= h($contact['email']) ?>"><?= h($contact['email']) ?></a></p></article>
                    <article class="contact-item"><h3>Phone</h3><p><?= h($contact['phone']) ?></p></article>
                    <article class="contact-item"><h3>Address</h3><p><?= h($contact['address']) ?></p></article>
                    <?php foreach (['telegram' => 'Telegram', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'other_social' => 'Social'] as $key => $label): ?>
                        <?php if (($contact[$key] ?? '') !== ''): ?><article class="contact-item"><h3><?= h($label) ?></h3><p><a href="<?= h(website_safe_url($contact[$key])) ?>"><?= h($label) ?></a></p></article><?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php if (website_flag($map, 'visible') && ($mapEmbed !== '' || $mapLink !== '')): ?>
                <div class="contact-map" id="map">
                    <?php if ($mapEmbed !== ''): ?><iframe src="<?= h($mapEmbed) ?>" title="Map of <?= h($map['address'] ?: $contact['address']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe><?php endif; ?>
                </div>
                <?php if ($mapLink !== ''): ?><p class="map-link"><a href="<?= h($mapLink) ?>" target="_blank" rel="noopener">Open map</a></p><?php endif; ?>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <?php if (!website_flag($contact, 'visible') && website_flag($map, 'visible') && ($mapEmbed !== '' || $mapLink !== '')): ?>
            <section class="contact" id="map">
                <div class="section-heading">
                    <p class="eyebrow">Map</p>
                    <h2><?= h($map['address'] ?: 'Find us') ?></h2>
                </div>
                <div class="contact-map">
                    <?php if ($mapEmbed !== ''): ?><iframe src="<?= h($mapEmbed) ?>" title="Map of <?= h($map['address'] ?: 'Digital Equb') ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe><?php endif; ?>
                </div>
                <?php if ($mapLink !== ''): ?><p class="map-link"><a href="<?= h($mapLink) ?>" target="_blank" rel="noopener">Open map</a></p><?php endif; ?>
            </section>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <?php if (website_flag($footer, 'visible')): ?>
    <footer class="footer" style="background: <?= h($footer['background'] ?: '#062e23') ?>">
        <div class="footer-container">
            <div class="footer-column footer-brand">
                <img src="<?= h($footerLogo) ?>" alt="<?= h($brand['brand_name'] ?: 'Digital Equb') ?>">
                <p><?= h($footer['description']) ?></p>
            </div>
            <div class="footer-column">
                <h3><?= h($footer['quick_title'] ?? 'Quick links') ?></h3>
                <?php foreach (website_lines((string) $footer['quick_links']) as $link): ?>
                    <a href="<?= h(website_safe_url($link['href'])) ?>"><?= h($link['label']) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="footer-column">
                <h3><?= h($footer['legal_title'] ?? 'Legal') ?></h3>
                <?php foreach (website_lines((string) $footer['service_links']) as $link): ?>
                    <a href="<?= h(website_safe_url($link['href'])) ?>"><?= h($link['label']) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="footer-column" id="footerAccountLinks">
                <h3><?= h($footer['account_title'] ?? 'Account') ?></h3>
                <div id="footerAuthLinks">
                <?php if (!empty($session['authenticated'])): ?>
                    <a href="<?= h($session['dashboard']) ?>"><?= h($session['label']) ?></a>
                <?php else: ?>
                    <a href="login.php">Log in</a>
                    <a href="register.php">Create account</a>
                <?php endif; ?>
                </div>
                <p>Email: <?= h($contact['email']) ?></p>
                <?php foreach (['telegram' => 'Telegram', 'facebook' => 'Facebook', 'instagram' => 'Instagram'] as $key => $label): ?>
                    <?php if (($contact[$key] ?? '') !== ''): ?><a href="<?= h(website_safe_url($contact[$key])) ?>"><?= h($label) ?></a><?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="footer-bottom">
            <p><?= h($copyrightText) ?></p>
        </div>
    </footer>
    <?php endif; ?>
</body>
</html>
