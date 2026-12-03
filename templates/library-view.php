<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables are local to the method that includes this file
if (!defined('ABSPATH')) {
    exit;
}

// Built-in starter templates removed: only saved (My Templates) and premade (library-presets) cards are listed.
$templates = []; /* ZAPPOPPOP_NO_HARDCODED */

// User-saved templates (Builder > Save As Template)
$zappoppop_user_tpls = get_option('zappoppop_user_templates', []);
$zappoppop_user_cards = [];
/* ZPP_LIB_LOCKED: ids (My Templates) that a companion plugin marks as store downloads: no Download, no Edit */
$zappoppop_locked_ids = apply_filters('zappoppop_library_locked_ids', []);
$zappoppop_locked_ids = is_array($zappoppop_locked_ids) ? array_map('strval', $zappoppop_locked_ids) : [];
if (is_array($zappoppop_user_tpls)) {
    foreach (array_reverse($zappoppop_user_tpls) as $ut) {
        if (!is_array($ut) || empty($ut['id'])) { continue; }
        $zappoppop_user_cards[] = [
            'id'          => $ut['id'],
            'category'    => (isset($ut['category']) && $ut['category'] !== '') ? $ut['category'] : 'custom',
            'cat_label'   => __('My Templates', 'zappoppop'),
            'title'       => isset($ut['title']) ? $ut['title'] : '',
            'description' => isset($ut['description']) ? $ut['description'] : '',
            'icon'        => 'dashicons-saved',
            'bg_preview'  => 'linear-gradient(135deg, #00a32a, #0f172a)',
            'image'       => isset($ut['image']) ? $ut['image'] : '',
            'user'        => true,
            'no_download' => in_array((string) $ut['id'], $zappoppop_locked_ids, true),
            'no_edit'     => in_array((string) $ut['id'], $zappoppop_locked_ids, true),
            'pro_missing' => (isset($ut['requires']) && $ut['requires'] === 'pro') && !(class_exists('ZapPopPop_Pro_API') && ZapPopPop_Pro_API::is_active()), /* ZPP_REQUIRES */
            'added'       => isset($ut['created']) ? (int) $ut['created'] : 0, /* ZPP_NEW_USER */
            'config'      => [
                'meta'     => ['width' => isset($ut['width']) ? (int) $ut['width'] : 640, 'height' => isset($ut['height']) ? (int) $ut['height'] : 400, 'bg_mode' => 'solid', 'bg_color' => '#ffffff'],
                'triggers' => new stdClass(),
                'elements' => isset($ut['elements']) && is_array($ut['elements']) ? $ut['elements'] : [],
            ],
        ];
    }
}

// Premade templates (library-presets/*.json)
if (!class_exists('ZapPopPop_Library_Presets')) { require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-library-presets.php'; }
$zappoppop_preset_cards = [];
foreach (ZapPopPop_Library_Presets::all() as $zappoppop_pt) {
    $zappoppop_preset_cards[] = [
        'id'          => $zappoppop_pt['id'],
        'category'    => $zappoppop_pt['category'],
        'cat_label'   => __('Premade', 'zappoppop'),
        'title'       => $zappoppop_pt['title'],
        'description' => $zappoppop_pt['description'],
        'icon'        => 'dashicons-layout',
        'bg_preview'  => 'linear-gradient(135deg, #2563eb, #0f172a)',
        'image'       => $zappoppop_pt['image'],
        'preset'      => true,
        'added'       => isset($zappoppop_pt['added']) ? (int) $zappoppop_pt['added'] : 0, /* ZPP_NEW_PRESET */
        'tier'        => isset($zappoppop_pt['tier']) ? $zappoppop_pt['tier'] : 'free',
        'badge'       => isset($zappoppop_pt['badge']) ? $zappoppop_pt['badge'] : null,
        'no_download' => !empty($zappoppop_pt['no_download']),
        'config'      => [
            'meta'     => ['width' => $zappoppop_pt['width'], 'height' => $zappoppop_pt['height'], 'bg_mode' => 'solid', 'bg_color' => '#ffffff'],
            'triggers' => new stdClass(),
            'elements' => $zappoppop_pt['elements'],
        ],
    ];
}
/* ZPP_LIB_REMOTE_HOOKS: a companion plugin (ZapPopPop Pro) may add cards, e.g. store templates not downloaded yet.
   Core only normalises the shape: no markup, CSS or URLs from the filter reach the page unescaped. */
$zappoppop_extra_cards = apply_filters('zappoppop_library_cards', array());
if (is_array($zappoppop_extra_cards)) {
    foreach (array_slice($zappoppop_extra_cards, 0, 500) as $zappoppop_xc) {
        if (!is_array($zappoppop_xc) || empty($zappoppop_xc['id']) || !is_string($zappoppop_xc['id']) || empty($zappoppop_xc['title']) || !is_string($zappoppop_xc['title'])) { continue; }
        $zappoppop_xid = sanitize_key($zappoppop_xc['id']);
        if ($zappoppop_xid === '') { continue; }
        $zappoppop_xtotal = isset($zappoppop_xc['elements_total']) ? max(0, min(60, (int) $zappoppop_xc['elements_total'])) : 0;
        $zappoppop_xel = array();
        for ($zappoppop_xi = 0; $zappoppop_xi < $zappoppop_xtotal; $zappoppop_xi++) { $zappoppop_xel[] = array('type' => 'element', 'left' => 0, 'top' => 0, 'width' => 100, 'height' => 40); }
        $zappoppop_preset_cards[] = array(
            'id'          => $zappoppop_xid,
            'category'    => isset($zappoppop_xc['category']) && is_string($zappoppop_xc['category']) && $zappoppop_xc['category'] !== '' ? sanitize_key($zappoppop_xc['category']) : 'custom',
            'cat_label'   => __('Premade', 'zappoppop'),
            'title'       => sanitize_text_field($zappoppop_xc['title']),
            'description' => isset($zappoppop_xc['description']) && is_string($zappoppop_xc['description']) ? sanitize_textarea_field($zappoppop_xc['description']) : '',
            'icon'        => 'dashicons-layout',
            'bg_preview'  => 'linear-gradient(135deg, #2563eb, #0f172a)',
            'image'       => isset($zappoppop_xc['image']) && is_string($zappoppop_xc['image']) ? esc_url_raw($zappoppop_xc['image']) : '',
            'preset'      => false,
            'remote'      => true,
            'remote_data' => isset($zappoppop_xc['remote_data']) && is_array($zappoppop_xc['remote_data']) ? $zappoppop_xc['remote_data'] : array(),
            'added'       => isset($zappoppop_xc['added']) ? max(0, (int) $zappoppop_xc['added']) : 0,
            'tier'        => (isset($zappoppop_xc['tier']) && $zappoppop_xc['tier'] === 'pro') ? 'pro' : 'free',
            'badge'       => isset($zappoppop_xc['badge']) && is_array($zappoppop_xc['badge']) ? $zappoppop_xc['badge'] : null,
            'no_download' => true,
            'config'      => array(
                'meta'     => array(
                    'width'    => isset($zappoppop_xc['width']) ? max(100, (int) $zappoppop_xc['width']) : 640,
                    'height'   => isset($zappoppop_xc['height']) ? max(100, (int) $zappoppop_xc['height']) : 400,
                    'bg_mode'  => 'solid',
                    'bg_color' => '#ffffff',
                ),
                'triggers' => new stdClass(),
                'elements' => $zappoppop_xel,
            ),
        );
    }
}
$templates = array_merge($zappoppop_user_cards, $zappoppop_preset_cards, $templates);

// Keep card badges in sync with renamed categories
if (!class_exists('ZapPopPop_Ajax_Templates')) { require_once ZAPPOPPOP_PATH . 'includes/ajax/class-ajax-templates.php'; }
$zappoppop_cat_map = [];
$zappoppop_cat_alias = ZapPopPop_Ajax_Templates::category_aliases(); /* ZPP_CAT_ALIAS */
foreach (ZapPopPop_Ajax_Templates::get_categories() as $zappoppop_c) { $zappoppop_cat_map[$zappoppop_c['slug']] = $zappoppop_c['label']; }
foreach ($templates as $zappoppop_i => $zappoppop_t) {
    if (isset($zappoppop_cat_alias[$zappoppop_t['category']]) && !isset($zappoppop_cat_map[$zappoppop_t['category']])) { $templates[$zappoppop_i]['category'] = $zappoppop_cat_alias[$zappoppop_t['category']]; $zappoppop_t['category'] = $zappoppop_cat_alias[$zappoppop_t['category']]; }
    /* ZAPPOPPOP_TPL_CAT_FALLBACK: deleted category -> My Templates */
    if (!empty($zappoppop_t['user']) && !isset($zappoppop_cat_map[$zappoppop_t['category']])) { $templates[$zappoppop_i]['category'] = 'custom'; $zappoppop_t['category'] = 'custom'; }
    if (isset($zappoppop_cat_map[$zappoppop_t['category']])) { $templates[$zappoppop_i]['cat_label'] = $zappoppop_cat_map[$zappoppop_t['category']]; }
}
?>
<div class="wrap zappoppop-dash zappoppop-library-wrap">
    <!-- Catalog Header Toolbar & Category Filters -->
    <?php include ZAPPOPPOP_PATH . 'templates/library/header.php'; ?>
    <?php $zappoppop_hidden_n = count(ZapPopPop_Library_Presets::hidden()); /* ZAPPOPPOP_PRESET_HIDE */
    if ($zappoppop_hidden_n > 0) : ?>
        <p class="zappoppop-restore-wrap" style="margin:8px 0 12px;font-size:12px;color:#64748b;">
            <?php /* translators: %d: number of hidden templates */ printf(esc_html(_n('%d hidden template.', '%d hidden templates.', $zappoppop_hidden_n, 'zappoppop')), (int) $zappoppop_hidden_n); ?>
            <a href="#" class="zappoppop-restore-presets" style="font-weight:600;"><?php esc_html_e('Restore', 'zappoppop'); ?></a>
        </p>
    <?php endif; ?>

    <?php /* ZPP_LIB_AI_BTN: inline Generate with AI card removed; the button lives in the top bar (bar-actions.php) */ ?>
    <?php do_action('zappoppop_library_promo_slot'); /* ZPP_LIB_PROMO: dismissible hint about the Pro template library */ ?>

    <!-- Responsive Template Cards Grid -->
    <?php $zappoppop_pg_pos = 'top'; include ZAPPOPPOP_PATH . 'templates/library/pager.php'; ?>
    <?php include ZAPPOPPOP_PATH . 'templates/library/grid.php'; ?>
    <?php $zappoppop_pg_pos = 'bottom'; include ZAPPOPPOP_PATH . 'templates/library/pager.php'; ?>

    <!-- Template Inspection & Preview Modal -->
    <?php include ZAPPOPPOP_PATH . 'templates/library/modal-preview.php'; ?>

    <!-- Category Manager (gear icon) -->
    <?php include ZAPPOPPOP_PATH . 'templates/library/modal-categories.php'; ?>

    <!-- Template info editor (Edit icon) -->
    <?php include ZAPPOPPOP_PATH . 'templates/library/modal-template-edit.php'; ?>
</div>
