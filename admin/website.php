<?php
// Digital Equb team: Hikma Mustefa, Dagmawi Lencho, Biniam Selamu, Yeyis Tsegaye, Elroie Girma, Henok Abebe
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_admin();

$tabs = [
    'general' => t('General'),
    'hero' => t('Hero'),
    'nav' => t('Navigation'),
    'about' => t('About'),
    'services' => t('Services'),
    'how' => t('How it works'),
    'equbs' => t('Equbs'),
    'payments' => t('Payments'),
    'why' => t('Why'),
    'faq' => t('FAQ'),
    'contact' => t('Contact'),
    'map' => t('Map'),
    'branding' => t('Branding'),
    'footer' => t('Footer'),
    'copyright' => t('Copyright'),
    'seo' => t('SEO'),
];
$tab = (string) ($_GET['tab'] ?? 'hero');
if (!isset($tabs[$tab])) {
    $tab = 'hero';
}

$draft = website_draft();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_check($_POST['csrf'] ?? null)) {
    $action = (string) ($_POST['action'] ?? 'save');
    try {
        if ($action === 'publish') {
            website_publish();
            audit_log('website_published', 'website', null, 'Landing page published');
            flash_set('success', t('Landing page changes are now public.'));
            redirect('website.php?tab=' . urlencode($tab));
        }

        $section = (string) ($_POST['section'] ?? $tab);
        if ($section === 'how') {
            $steps = [];
            $titles = $_POST['step_title'] ?? [];
            if (is_array($titles)) {
                foreach ($titles as $index => $title) {
                    $title = trim((string) $title);
                    if ($title === '') {
                        continue;
                    }
                    $image = (string) (($_POST['step_image_existing'][$index] ?? ''));
                    $uploaded = website_upload('step_image_' . $index, 'step');
                    $steps[] = [
                        'title' => $title,
                        'description' => trim((string) (($_POST['step_description'][$index] ?? ''))),
                        'image' => $uploaded ?: $image,
                    ];
                }
            }
            if (trim((string) ($_POST['new_step_title'] ?? '')) !== '') {
                $steps[] = [
                    'title' => trim((string) $_POST['new_step_title']),
                    'description' => trim((string) ($_POST['new_step_description'] ?? '')),
                    'image' => website_upload('new_step_image', 'step') ?: '',
                ];
            }
            $draft['how'] = [
                'visible' => !empty($_POST['flags']['visible']) ? '1' : '0',
                'eyebrow' => trim((string) ($_POST['fields']['eyebrow'] ?? '')),
                'title' => trim((string) ($_POST['fields']['title'] ?? '')),
                'description' => trim((string) ($_POST['fields']['description'] ?? '')),
                'steps' => $steps,
            ];
        } elseif ($section === 'why') {
            $items = [];
            $titles = $_POST['why_title'] ?? [];
            if (is_array($titles)) {
                foreach ($titles as $index => $title) {
                    $title = trim((string) $title);
                    if ($title === '') {
                        continue;
                    }
                    $items[] = [
                        'title' => $title,
                        'description' => trim((string) (($_POST['why_description'][$index] ?? ''))),
                    ];
                }
            }
            if (trim((string) ($_POST['new_why_title'] ?? '')) !== '') {
                $items[] = [
                    'title' => trim((string) $_POST['new_why_title']),
                    'description' => trim((string) ($_POST['new_why_description'] ?? '')),
                ];
            }
            $draft['why'] = [
                'visible' => !empty($_POST['flags']['visible']) ? '1' : '0',
                'eyebrow' => trim((string) ($_POST['fields']['eyebrow'] ?? '')),
                'title' => trim((string) ($_POST['fields']['title'] ?? '')),
                'items' => $items,
            ];
        } elseif ($section === 'faq') {
            $items = [];
            $questions = $_POST['faq_question'] ?? [];
            if (is_array($questions)) {
                foreach ($questions as $index => $question) {
                    $question = trim((string) $question);
                    if ($question === '') {
                        continue;
                    }
                    $items[] = [
                        'question' => $question,
                        'answer' => trim((string) (($_POST['faq_answer'][$index] ?? ''))),
                    ];
                }
            }
            if (trim((string) ($_POST['new_faq_question'] ?? '')) !== '') {
                $items[] = [
                    'question' => trim((string) $_POST['new_faq_question']),
                    'answer' => trim((string) ($_POST['new_faq_answer'] ?? '')),
                ];
            }
            $draft['faq'] = [
                'visible' => !empty($_POST['flags']['visible']) ? '1' : '0',
                'eyebrow' => trim((string) ($_POST['fields']['eyebrow'] ?? '')),
                'title' => trim((string) ($_POST['fields']['title'] ?? '')),
                'items' => $items,
            ];
        } elseif ($section === 'services') {
            $services = [];
            $names = $_POST['service_name'] ?? [];
            if (is_array($names)) {
                foreach ($names as $index => $name) {
                    $name = trim((string) $name);
                    if ($name === '') {
                        continue;
                    }
                    $image = (string) (($_POST['service_image_existing'][$index] ?? ''));
                    $fileKey = 'service_image_' . $index;
                    $uploaded = website_upload($fileKey, 'service');
                    $services[] = [
                        'id' => (string) (($_POST['service_id'][$index] ?? '') ?: ('svc-' . bin2hex(random_bytes(3)))),
                        'name' => $name,
                        'description' => trim((string) (($_POST['service_description'][$index] ?? ''))),
                        'image' => $uploaded ?: $image,
                        'enabled' => !empty($_POST['service_enabled'][$index]) ? '1' : '0',
                        'order' => (int) (($_POST['service_order'][$index] ?? ($index + 1))),
                    ];
                }
            }
            if (!empty($_POST['new_service_name'])) {
                $services[] = [
                    'id' => 'svc-' . bin2hex(random_bytes(3)),
                    'name' => trim((string) $_POST['new_service_name']),
                    'description' => trim((string) ($_POST['new_service_description'] ?? '')),
                    'image' => website_upload('new_service_image', 'service') ?: '',
                    'enabled' => '1',
                    'order' => count($services) + 1,
                ];
            }
            $draft['services'] = $services;
        } else {
            $fields = $_POST['fields'] ?? [];
            if (!is_array($fields)) {
                $fields = [];
            }
            foreach ($fields as $key => $value) {
                $draft[$section][$key] = is_string($value) ? trim($value) : $value;
            }
            foreach (['visible', 'website_available', 'maintenance_mode', 'announcement_visible', 'show_eyebrow', 'show_headline', 'show_subtitle', 'show_description', 'show_cta', 'show_secondary', 'show_image', 'show_upcoming', 'show_active', 'auto_year'] as $flag) {
                if (array_key_exists($flag, $draft[$section] ?? []) || isset($_POST['flags'][$flag])) {
                    $draft[$section][$flag] = !empty($_POST['flags'][$flag]) ? '1' : '0';
                }
            }
            foreach (['hero_image', 'background_image', 'image', 'logo', 'footer_logo', 'logo_light', 'logo_dark', 'favicon', 'og_image'] as $fileField) {
                $uploaded = website_upload($fileField, $section . '-' . $fileField);
                if ($uploaded) {
                    if ($section === 'seo' && $fileField === 'og_image') {
                        $draft['seo']['og_image'] = $uploaded;
                    } elseif ($section === 'branding' && isset($draft['branding'][$fileField])) {
                        $draft['branding'][$fileField] = $uploaded;
                    } elseif (isset($draft[$section][$fileField]) || in_array($fileField, ['hero_image', 'background_image', 'image'], true)) {
                        $draft[$section][$fileField] = $uploaded;
                    }
                }
            }
            if ($section === 'map') {
                $lat = (string) ($draft['map']['latitude'] ?? '');
                $lng = (string) ($draft['map']['longitude'] ?? '');
                if ($lat !== '' && (!is_numeric($lat) || abs((float) $lat) > 90)) {
                    throw new RuntimeException(t('Latitude must be between -90 and 90.'));
                }
                if ($lng !== '' && (!is_numeric($lng) || abs((float) $lng) > 180)) {
                    throw new RuntimeException(t('Longitude must be between -180 and 180.'));
                }
                $embed = trim((string) ($draft['map']['embed_url'] ?? ''));
                if ($embed !== '' && !preg_match('#^https://(maps\.google\.com|www\.google\.com)/#i', $embed)) {
                    throw new RuntimeException(t('Map embed URL must be a Google Maps HTTPS link.'));
                }
            }
            if ($section === 'branding' && !preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($draft['branding']['theme_color'] ?? ''))) {
                throw new RuntimeException(t('Theme color must be a hex value such as #0a4d3b.'));
            }
            if ($section === 'footer' && !preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($draft['footer']['background'] ?? ''))) {
                throw new RuntimeException(t('Footer background must be a hex value such as #062e23.'));
            }
        }

        website_save_draft($draft);
        audit_log('website_draft_saved', 'website', null, 'Saved ' . $section);
        if ($action === 'save_draft') {
            flash_set('success', t('Draft saved. Preview it, then publish when ready.'));
        } else {
            website_publish();
            audit_log('website_published', 'website', null, 'Landing page published from ' . $section);
            flash_set('success', t('Landing page updated. The public website now shows these changes.'));
        }
        redirect('website.php?tab=' . urlencode($section));
    } catch (Throwable $e) {
        $error = t($e->getMessage());
        $draft = website_draft();
    }
}

dash_start(t('Landing Page'), 'admin', 'website.php');
$publishedAt = setting('website_published_at', '');
$draftAt = setting('website_draft_saved_at', '');
?>
<div class="page-head">
    <div>
        <h1><?= th('Landing Page Management') ?></h1>
        <p class="muted"><?= th('Save and publish updates the public landing page. Equb cards still come from Equb records.') ?></p>
    </div>
    <div class="quick-actions">
        <a class="btn secondary" href="../index.php?preview=1" target="_blank" rel="noopener"><?= th('Preview website') ?></a>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="action" value="publish">
            <button class="btn" type="submit"><?= th('Publish changes') ?></button>
        </form>
    </div>
</div>
<p class="muted"><?= th('Published') ?>: <?= h($publishedAt ?: t('not yet')) ?> · <?= th('Draft saved') ?>: <?= h($draftAt ?: t('not yet')) ?></p>
<?php if ($draftAt && $publishedAt && $draftAt > $publishedAt): ?><p class="banner error"><?= th('You have unpublished landing page changes. Save and publish to update the public website.') ?></p><?php endif; ?>
<?php if ($error): ?><p class="banner error"><?= h($error) ?></p><?php endif; ?>

<nav class="website-tabs">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="<?= $tab === $key ? 'active' : '' ?>" href="website.php?tab=<?= h($key) ?>"><?= th($label) ?></a>
    <?php endforeach; ?>
</nav>

<form method="post" enctype="multipart/form-data" class="form-card" id="websiteForm">
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="section" value="<?= h($tab) ?>">

    <?php if ($tab === 'general'): $g = $draft['general']; ?>
        <div class="form-grid">
            <div class="field"><label><?= th('Website name') ?></label><input name="fields[website_name]" value="<?= h($g['website_name']) ?>" required></div>
            <div class="field"><label><?= th('Default language') ?></label><input name="fields[language]" value="<?= h($g['language']) ?>"></div>
            <div class="field full"><label><?= th('Website description') ?></label><textarea name="fields[website_description]"><?= h($g['website_description']) ?></textarea></div>
            <div class="field full"><label><?= th('Announcement') ?></label><input name="fields[announcement]" value="<?= h($g['announcement']) ?>"></div>
            <label class="check"><input type="checkbox" name="flags[website_available]" <?= website_flag($g, 'website_available') ? 'checked' : '' ?>> <?= th('Public website available') ?></label>
            <label class="check"><input type="checkbox" name="flags[maintenance_mode]" <?= website_flag($g, 'maintenance_mode', '0') ? 'checked' : '' ?>> <?= th('Maintenance mode') ?></label>
            <label class="check"><input type="checkbox" name="flags[announcement_visible]" <?= website_flag($g, 'announcement_visible', '0') ? 'checked' : '' ?>> <?= th('Show announcement') ?></label>
        </div>
    <?php elseif ($tab === 'hero'): $s = $draft['hero']; ?>
        <div class="form-grid">
            <div class="field"><label><?= th('Eyebrow') ?></label><input name="fields[eyebrow]" value="<?= h($s['eyebrow']) ?>"></div>
            <div class="field"><label><?= th('Headline') ?></label><textarea name="fields[headline]"><?= h($s['headline']) ?></textarea></div>
            <div class="field full"><label><?= th('Subtitle') ?></label><input name="fields[subtitle]" value="<?= h($s['subtitle']) ?>"></div>
            <div class="field full"><label><?= th('Description') ?></label><textarea name="fields[description]"><?= h($s['description']) ?></textarea></div>
            <div class="field"><label><?= th('CTA text') ?></label><input name="fields[cta_text]" value="<?= h($s['cta_text']) ?>"></div>
            <div class="field"><label><?= th('CTA destination') ?></label><input name="fields[cta_url]" value="<?= h($s['cta_url']) ?>"></div>
            <div class="field"><label><?= th('Secondary button text') ?></label><input name="fields[secondary_text]" value="<?= h($s['secondary_text']) ?>"></div>
            <div class="field"><label><?= th('Secondary destination') ?></label><input name="fields[secondary_url]" value="<?= h($s['secondary_url']) ?>"></div>
            <div class="field"><label><?= th('Hero image') ?></label><input type="file" name="hero_image" accept="image/*"><?php if ($s['hero_image']): ?><img class="preview-thumb" src="../<?= h(website_asset_url($s['hero_image'])) ?>" alt=""><?php endif; ?></div>
            <div class="field"><label><?= th('Background image') ?></label><input type="file" name="background_image" accept="image/*"><?php if ($s['background_image']): ?><img class="preview-thumb" src="../<?= h(website_asset_url($s['background_image'])) ?>" alt=""><?php endif; ?></div>
            <div class="field full"><label><?= th('Trust items, one per line') ?></label><textarea name="fields[trust_items]"><?= h($s['trust_items'] ?? '') ?></textarea></div>
            <?php foreach (['visible' => 'Show hero', 'show_eyebrow' => 'Show eyebrow', 'show_headline' => 'Show headline', 'show_subtitle' => 'Show subtitle', 'show_description' => 'Show description', 'show_cta' => 'Show CTA', 'show_secondary' => 'Show secondary button', 'show_image' => 'Show hero image'] as $flag => $label): ?>
                <label class="check"><input type="checkbox" name="flags[<?= h($flag) ?>]" <?= website_flag($s, $flag) ? 'checked' : '' ?>> <?= th($label) ?></label>
            <?php endforeach; ?>
        </div>
    <?php elseif ($tab === 'nav'): $s = $draft['nav']; ?>
        <div class="form-grid">
            <div class="field full"><label><?= th('Menu links, one per line as Label|#anchor') ?></label><textarea name="fields[links]"><?= h($s['links'] ?? '') ?></textarea></div>
        </div>
    <?php elseif ($tab === 'about'): $s = $draft['about']; ?>
        <div class="form-grid">
            <div class="field"><label><?= th('Eyebrow') ?></label><input name="fields[eyebrow]" value="<?= h($s['eyebrow']) ?>"></div>
            <div class="field"><label><?= th('Title') ?></label><input name="fields[title]" value="<?= h($s['title']) ?>"></div>
            <div class="field full"><label><?= th('Description') ?></label><textarea name="fields[description]"><?= h($s['description']) ?></textarea></div>
            <div class="field full"><label><?= th('Introduction') ?></label><textarea name="fields[introduction]"><?= h($s['introduction']) ?></textarea></div>
            <div class="field full"><label><?= th('Mission') ?></label><textarea name="fields[mission]"><?= h($s['mission']) ?></textarea></div>
            <div class="field full"><label><?= th('Vision') ?></label><textarea name="fields[vision]"><?= h($s['vision']) ?></textarea></div>
            <div class="field full"><label><?= th('Core values') ?></label><textarea name="fields[values]"><?= h($s['values']) ?></textarea></div>
            <div class="field"><label><?= th('Supporting image') ?></label><input type="file" name="image" accept="image/*"><?php if ($s['image']): ?><img class="preview-thumb" src="../<?= h(website_asset_url($s['image'])) ?>" alt=""><?php endif; ?></div>
            <label class="check"><input type="checkbox" name="flags[visible]" <?= website_flag($s, 'visible') ? 'checked' : '' ?>> <?= th('Show about section') ?></label>
        </div>
    <?php elseif ($tab === 'services'): ?>
        <?php foreach ($draft['services'] as $index => $service): ?>
            <div class="form-grid service-row">
                <input type="hidden" name="service_id[<?= $index ?>]" value="<?= h($service['id'] ?? '') ?>">
                <input type="hidden" name="service_image_existing[<?= $index ?>]" value="<?= h($service['image'] ?? '') ?>">
                <div class="field"><label><?= th('Service name') ?></label><input name="service_name[<?= $index ?>]" value="<?= h($service['name'] ?? '') ?>"></div>
                <div class="field"><label><?= th('Display order') ?></label><input type="number" name="service_order[<?= $index ?>]" value="<?= (int) ($service['order'] ?? ($index + 1)) ?>"></div>
                <div class="field full"><label><?= th('Description') ?></label><textarea name="service_description[<?= $index ?>]"><?= h($service['description'] ?? '') ?></textarea></div>
                <div class="field"><label><?= th('Icon or image') ?></label><input type="file" name="service_image_<?= $index ?>" accept="image/*"><?php if (!empty($service['image'])): ?><img class="preview-thumb" src="../<?= h(website_asset_url($service['image'])) ?>" alt=""><?php endif; ?></div>
                <label class="check"><input type="checkbox" name="service_enabled[<?= $index ?>]" <?= (($service['enabled'] ?? '1') === '1') ? 'checked' : '' ?>> <?= th('Enabled') ?></label>
                <p class="muted"><?= th('Clear the name and save to delete this service.') ?></p>
            </div>
        <?php endforeach; ?>
        <h2><?= th('Add service') ?></h2>
        <div class="form-grid">
            <div class="field"><label><?= th('Service name') ?></label><input name="new_service_name"></div>
            <div class="field full"><label><?= th('Description') ?></label><textarea name="new_service_description"></textarea></div>
            <div class="field"><label><?= th('Icon or image') ?></label><input type="file" name="new_service_image" accept="image/*"></div>
        </div>
    <?php elseif ($tab === 'how'): $s = $draft['how']; ?>
        <div class="form-grid">
            <div class="field"><label><?= th('Eyebrow') ?></label><input name="fields[eyebrow]" value="<?= h($s['eyebrow']) ?>"></div>
            <div class="field"><label><?= th('Title') ?></label><input name="fields[title]" value="<?= h($s['title']) ?>"></div>
            <div class="field full"><label><?= th('Description') ?></label><textarea name="fields[description]"><?= h($s['description']) ?></textarea></div>
            <label class="check"><input type="checkbox" name="flags[visible]" <?= website_flag($s, 'visible') ? 'checked' : '' ?>> <?= th('Show how it works') ?></label>
        </div>
        <?php foreach (website_list($draft, 'how', 'steps') as $index => $step): ?>
            <div class="form-grid service-row">
                <input type="hidden" name="step_image_existing[<?= $index ?>]" value="<?= h($step['image'] ?? '') ?>">
                <div class="field"><label><?= th('Step title') ?></label><input name="step_title[<?= $index ?>]" value="<?= h($step['title'] ?? '') ?>"></div>
                <div class="field full"><label><?= th('Step description') ?></label><textarea name="step_description[<?= $index ?>]"><?= h($step['description'] ?? '') ?></textarea></div>
                <div class="field"><label><?= th('Step image') ?></label><input type="file" name="step_image_<?= $index ?>" accept="image/*"><?php if (!empty($step['image'])): ?><img class="preview-thumb" src="../<?= h(website_asset_url($step['image'])) ?>" alt=""><?php endif; ?></div>
                <p class="muted"><?= th('Clear the title and save to remove this step.') ?></p>
            </div>
        <?php endforeach; ?>
        <h2><?= th('Add step') ?></h2>
        <div class="form-grid">
            <div class="field"><label><?= th('Step title') ?></label><input name="new_step_title"></div>
            <div class="field full"><label><?= th('Step description') ?></label><textarea name="new_step_description"></textarea></div>
            <div class="field"><label><?= th('Step image') ?></label><input type="file" name="new_step_image" accept="image/*"></div>
        </div>
    <?php elseif ($tab === 'payments'): $s = $draft['payments']; ?>
        <div class="form-grid">
            <div class="field"><label><?= th('Eyebrow') ?></label><input name="fields[eyebrow]" value="<?= h($s['eyebrow']) ?>"></div>
            <div class="field"><label><?= th('Title') ?></label><input name="fields[title]" value="<?= h($s['title']) ?>"></div>
            <div class="field full"><label><?= th('Description') ?></label><textarea name="fields[description]"><?= h($s['description']) ?></textarea></div>
            <div class="field"><label><?= th('Telebirr title') ?></label><input name="fields[telebirr_title]" value="<?= h($s['telebirr_title']) ?>"></div>
            <div class="field"><label><?= th('CBE title') ?></label><input name="fields[cbe_title]" value="<?= h($s['cbe_title']) ?>"></div>
            <div class="field full"><label><?= th('Telebirr description') ?></label><textarea name="fields[telebirr_description]"><?= h($s['telebirr_description']) ?></textarea></div>
            <div class="field full"><label><?= th('CBE description') ?></label><textarea name="fields[cbe_description]"><?= h($s['cbe_description']) ?></textarea></div>
            <label class="check"><input type="checkbox" name="flags[visible]" <?= website_flag($s, 'visible', '0') ? 'checked' : '' ?>> <?= th('Show payments section') ?></label>
        </div>
        <p class="muted"><?= th('The Telebirr and CBE logos stay as the official provider marks on white cards.') ?></p>
    <?php elseif ($tab === 'why'): $s = $draft['why']; ?>
        <div class="form-grid">
            <div class="field"><label><?= th('Eyebrow') ?></label><input name="fields[eyebrow]" value="<?= h($s['eyebrow']) ?>"></div>
            <div class="field"><label><?= th('Title') ?></label><input name="fields[title]" value="<?= h($s['title']) ?>"></div>
            <label class="check"><input type="checkbox" name="flags[visible]" <?= website_flag($s, 'visible') ? 'checked' : '' ?>> <?= th('Show why section') ?></label>
        </div>
        <?php foreach (website_list($draft, 'why', 'items') as $index => $item): ?>
            <div class="form-grid service-row">
                <div class="field"><label><?= th('Benefit title') ?></label><input name="why_title[<?= $index ?>]" value="<?= h($item['title'] ?? '') ?>"></div>
                <div class="field full"><label><?= th('Benefit description') ?></label><textarea name="why_description[<?= $index ?>]"><?= h($item['description'] ?? '') ?></textarea></div>
                <p class="muted"><?= th('Clear the title and save to remove this benefit.') ?></p>
            </div>
        <?php endforeach; ?>
        <h2><?= th('Add benefit') ?></h2>
        <div class="form-grid">
            <div class="field"><label><?= th('Benefit title') ?></label><input name="new_why_title"></div>
            <div class="field full"><label><?= th('Benefit description') ?></label><textarea name="new_why_description"></textarea></div>
        </div>
    <?php elseif ($tab === 'faq'): $s = $draft['faq']; ?>
        <div class="form-grid">
            <div class="field"><label><?= th('Eyebrow') ?></label><input name="fields[eyebrow]" value="<?= h($s['eyebrow']) ?>"></div>
            <div class="field"><label><?= th('Title') ?></label><input name="fields[title]" value="<?= h($s['title']) ?>"></div>
            <label class="check"><input type="checkbox" name="flags[visible]" <?= website_flag($s, 'visible') ? 'checked' : '' ?>> <?= th('Show FAQ') ?></label>
        </div>
        <?php foreach (website_list($draft, 'faq', 'items') as $index => $item): ?>
            <div class="form-grid service-row">
                <div class="field full"><label><?= th('Question') ?></label><input name="faq_question[<?= $index ?>]" value="<?= h($item['question'] ?? '') ?>"></div>
                <div class="field full"><label><?= th('Answer') ?></label><textarea name="faq_answer[<?= $index ?>]"><?= h($item['answer'] ?? '') ?></textarea></div>
                <p class="muted"><?= th('Clear the question and save to delete this item.') ?></p>
            </div>
        <?php endforeach; ?>
        <h2><?= th('Add question') ?></h2>
        <div class="form-grid">
            <div class="field full"><label><?= th('Question') ?></label><input name="new_faq_question"></div>
            <div class="field full"><label><?= th('Answer') ?></label><textarea name="new_faq_answer"></textarea></div>
        </div>
    <?php elseif ($tab === 'equbs'): $s = $draft['equbs']; ?>
        <p class="muted"><?= th('Card details always come from Equb records. Use Equb Management to publish or unpublish a group.') ?></p>
        <div class="form-grid">
            <div class="field"><label><?= th('Section title') ?></label><input name="fields[title]" value="<?= h($s['title']) ?>"></div>
            <div class="field"><label><?= th('Subtitle') ?></label><input name="fields[subtitle]" value="<?= h($s['subtitle']) ?>"></div>
            <div class="field full"><label><?= th('Description') ?></label><textarea name="fields[description]"><?= h($s['description']) ?></textarea></div>
            <div class="field"><label><?= th('Categories filter') ?></label><input name="fields[categories]" value="<?= h($s['categories']) ?>" placeholder="<?= th('Optional, comma separated') ?>"></div>
            <div class="field"><label><?= th('Cards to display') ?></label><input type="number" min="1" max="24" name="fields[limit]" value="<?= h($s['limit']) ?>"></div>
            <div class="field"><label><?= th('CTA text') ?></label><input name="fields[cta_text]" value="<?= h($s['cta_text']) ?>"></div>
            <div class="field"><label><?= th('CTA destination') ?></label><input name="fields[cta_url]" value="<?= h($s['cta_url']) ?>"></div>
            <label class="check"><input type="checkbox" name="flags[visible]" <?= website_flag($s, 'visible') ? 'checked' : '' ?>> <?= th('Show Equb section') ?></label>
            <label class="check"><input type="checkbox" name="flags[show_upcoming]" <?= website_flag($s, 'show_upcoming') ? 'checked' : '' ?>> <?= th('Show upcoming Equbs') ?></label>
            <label class="check"><input type="checkbox" name="flags[show_active]" <?= website_flag($s, 'show_active') ? 'checked' : '' ?>> <?= th('Show active Equbs') ?></label>
        </div>
    <?php elseif ($tab === 'contact'): $s = $draft['contact']; ?>
        <div class="form-grid">
            <div class="field"><label><?= th('Eyebrow') ?></label><input name="fields[eyebrow]" value="<?= h($s['eyebrow'] ?? 'Contact') ?>"></div>
            <div class="field"><label><?= th('Title') ?></label><input name="fields[title]" value="<?= h($s['title']) ?>"></div>
            <div class="field full"><label><?= th('Description') ?></label><textarea name="fields[description]"><?= h($s['description']) ?></textarea></div>
            <div class="field"><label><?= th('Phone') ?></label><input name="fields[phone]" value="<?= h($s['phone']) ?>"></div>
            <div class="field"><label><?= th('Email') ?></label><input type="email" name="fields[email]" value="<?= h($s['email']) ?>"></div>
            <div class="field full"><label><?= th('Address') ?></label><input name="fields[address]" value="<?= h($s['address']) ?>"></div>
            <div class="field"><label><?= th('Telegram') ?></label><input name="fields[telegram]" value="<?= h($s['telegram']) ?>"></div>
            <div class="field"><label><?= th('Facebook') ?></label><input name="fields[facebook]" value="<?= h($s['facebook']) ?>"></div>
            <div class="field"><label><?= th('Instagram') ?></label><input name="fields[instagram]" value="<?= h($s['instagram']) ?>"></div>
            <div class="field"><label><?= th('Other social link') ?></label><input name="fields[other_social]" value="<?= h($s['other_social']) ?>"></div>
            <label class="check"><input type="checkbox" name="flags[visible]" <?= website_flag($s, 'visible') ? 'checked' : '' ?>> <?= th('Show contact section') ?></label>
        </div>
    <?php elseif ($tab === 'map'): $s = $draft['map']; $embed = website_map_embed($s); ?>
        <div class="form-grid">
            <div class="field full"><label><?= th('Displayed address') ?></label><input name="fields[address]" value="<?= h($s['address']) ?>"></div>
            <div class="field"><label><?= th('Latitude') ?></label><input name="fields[latitude]" value="<?= h($s['latitude']) ?>"></div>
            <div class="field"><label><?= th('Longitude') ?></label><input name="fields[longitude]" value="<?= h($s['longitude']) ?>"></div>
            <div class="field full"><label><?= th('Map embed URL') ?></label><input name="fields[embed_url]" value="<?= h($s['embed_url']) ?>"></div>
            <label class="check"><input type="checkbox" name="flags[visible]" <?= website_flag($s, 'visible') ? 'checked' : '' ?>> <?= th('Show map') ?></label>
        </div>
        <?php if ($embed): ?><div class="contact-map"><iframe src="<?= h($embed) ?>" title="<?= th('Map preview') ?>" loading="lazy"></iframe></div><?php endif; ?>
        <?php $mapLink = website_map_link($s); if ($mapLink): ?><p class="muted"><a href="<?= h($mapLink) ?>" target="_blank" rel="noopener"><?= th('Open in Google Maps') ?></a></p><?php endif; ?>
    <?php elseif ($tab === 'branding'): $s = $draft['branding']; ?>
        <div class="form-grid">
            <div class="field"><label><?= th('Brand name') ?></label><input name="fields[brand_name]" value="<?= h($s['brand_name']) ?>"></div>
            <div class="field"><label><?= th('Tagline') ?></label><input name="fields[tagline]" value="<?= h($s['tagline']) ?>"></div>
            <div class="field"><label><?= th('Theme color') ?></label><input name="fields[theme_color]" value="<?= h($s['theme_color']) ?>"></div>
            <?php foreach (['logo' => 'Main logo', 'footer_logo' => 'Footer logo', 'logo_light' => 'Light-mode logo', 'logo_dark' => 'Dark-mode logo', 'favicon' => 'Favicon'] as $field => $label): ?>
                <div class="field"><label><?= th($label) ?></label><input type="file" name="<?= h($field) ?>" accept="image/*,.ico,.svg"><?php if (!empty($s[$field])): ?><img class="preview-thumb" src="../<?= h(website_asset_url($s[$field])) ?>" alt=""><?php endif; ?></div>
            <?php endforeach; ?>
        </div>
    <?php elseif ($tab === 'footer'): $s = $draft['footer']; ?>
        <div class="form-grid">
            <div class="field full"><label><?= th('Footer description') ?></label><textarea name="fields[description]"><?= h($s['description']) ?></textarea></div>
            <div class="field"><label><?= th('Footer background') ?></label><input name="fields[background]" value="<?= h($s['background']) ?>"></div>
            <div class="field"><label><?= th('Quick links title') ?></label><input name="fields[quick_title]" value="<?= h($s['quick_title'] ?? 'Quick links') ?>"></div>
            <div class="field"><label><?= th('Legal links title') ?></label><input name="fields[legal_title]" value="<?= h($s['legal_title'] ?? 'Legal') ?>"></div>
            <div class="field"><label><?= th('Account title') ?></label><input name="fields[account_title]" value="<?= h($s['account_title'] ?? 'Account') ?>"></div>
            <div class="field full"><label><?= th('Quick links, one per line as Label|#anchor') ?></label><textarea name="fields[quick_links]"><?= h($s['quick_links']) ?></textarea></div>
            <div class="field full"><label><?= th('Legal links, one per line as Label|url') ?></label><textarea name="fields[service_links]"><?= h($s['service_links']) ?></textarea></div>
            <label class="check"><input type="checkbox" name="flags[visible]" <?= website_flag($s, 'visible') ? 'checked' : '' ?>> <?= th('Show footer') ?></label>
        </div>
    <?php elseif ($tab === 'copyright'): $s = $draft['copyright']; ?>
        <div class="form-grid">
            <div class="field full"><label><?= th('Copyright text') ?></label><input name="fields[text]" value="<?= h($s['text']) ?>"></div>
            <div class="field"><label><?= th('Year') ?></label><input name="fields[year]" value="<?= h($s['year']) ?>"></div>
            <div class="field full"><label><?= th('Custom statement') ?></label><input name="fields[statement]" value="<?= h($s['statement']) ?>" placeholder="<?= th('Optional full copyright line') ?>"></div>
            <label class="check"><input type="checkbox" name="flags[auto_year]" <?= website_flag($s, 'auto_year') ? 'checked' : '' ?>> <?= th('Update the year automatically') ?></label>
        </div>
    <?php elseif ($tab === 'seo'): $s = $draft['seo']; ?>
        <div class="form-grid">
            <div class="field full"><label><?= th('Website title') ?></label><input name="fields[title]" value="<?= h($s['title']) ?>"></div>
            <div class="field full"><label><?= th('Meta description') ?></label><textarea name="fields[description]"><?= h($s['description']) ?></textarea></div>
            <div class="field full"><label><?= th('Meta keywords') ?></label><input name="fields[keywords]" value="<?= h($s['keywords']) ?>"></div>
            <div class="field"><label><?= th('Open Graph title') ?></label><input name="fields[og_title]" value="<?= h($s['og_title']) ?>"></div>
            <div class="field full"><label><?= th('Open Graph description') ?></label><textarea name="fields[og_description]"><?= h($s['og_description']) ?></textarea></div>
            <div class="field"><label><?= th('Canonical URL') ?></label><input name="fields[canonical]" value="<?= h($s['canonical']) ?>"></div>
            <div class="field"><label><?= th('Social sharing image') ?></label><input type="file" name="og_image" accept="image/*"><?php if ($s['og_image']): ?><img class="preview-thumb" src="../<?= h(website_asset_url($s['og_image'])) ?>" alt=""><?php endif; ?></div>
        </div>
    <?php endif; ?>

    <p class="quick-actions">
        <button class="btn" type="submit" name="action" value="save"><?= th('Save and publish') ?></button>
        <button class="btn secondary" type="submit" name="action" value="save_draft"><?= th('Save draft') ?></button>
    </p>
</form>
<script>
(() => {
    const form = document.getElementById("websiteForm");
    let dirty = false;
    form?.addEventListener("input", () => { dirty = true; });
    form?.addEventListener("change", () => { dirty = true; });
    form?.addEventListener("submit", () => { dirty = false; });
    window.addEventListener("beforeunload", (event) => {
        if (!dirty) return;
        event.preventDefault();
        event.returnValue = "";
    });
})();
</script>
<?php dash_end(); ?>
