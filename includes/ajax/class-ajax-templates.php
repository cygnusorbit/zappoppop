<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('ZapPopPop_Sanitizer')) {
    require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-sanitizer.php';
}

/**
 * User-saved popup templates ("Save As Template" -> Popups Library).
 * Stored in option zappoppop_user_templates (non-autoloaded).
 */
class ZapPopPop_Ajax_Templates {
    const OPT = 'zappoppop_user_templates';

    public function __construct() {
        add_action('wp_ajax_zappoppop_template_save', array($this, 'save'));
        add_action('wp_ajax_zappoppop_template_thumb', array($this, 'thumb')); /* ZPP_AUTO_THUMB */
        add_action('wp_ajax_zappoppop_template_use', array($this, 'use_template'));
        add_action('wp_ajax_zappoppop_template_delete', array($this, 'delete'));
        add_action('wp_ajax_zappoppop_template_restore_presets', array($this, 'restore_presets'));
        add_action('wp_ajax_zappoppop_template_download', array($this, 'download'));
        add_action('wp_ajax_zappoppop_template_get', array($this, 'get_one'));
        add_action('wp_ajax_zappoppop_template_update', array($this, 'update_info'));
        add_action('wp_ajax_zappoppop_library_cats_save', array($this, 'save_categories'));
        add_action('wp_ajax_zappoppop_template_preview', array($this, 'preview'));
    }

    private function guard() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized action.', 'zappoppop')));
        }
        $nonce = isset($_REQUEST['nonce']) ? sanitize_text_field(wp_unslash($_REQUEST['nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'zappoppop_builder_nonce') && !wp_verify_nonce($nonce, 'zappoppop_admin_nonce')) {
            wp_send_json_error(array('message' => __('Security check failed. Please refresh the page.', 'zappoppop')));
        }
    }

    private function all() {
        $t = get_option(self::OPT, array());
        return is_array($t) ? $t : array();
    }

    /** Whitelist + sanitise a template payload (shared by Save As Template and Import). */
    public static function sanitize_object($obj) {
        if (!class_exists('ZapPopPop_Sanitizer')) {
            require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-sanitizer.php';
        }
        /* ZAPPOPPOP_TPL_WHITELIST: parity with the popup save whitelists */
        if (isset($obj->settings) && is_object($obj->settings)) {
            $obj->settings = ZapPopPop_Module_Bridge::sanitize_settings($obj->settings, 'template'); /* ZAPPOPPOP_EXT_SETTINGS */
            $bgc = isset($obj->settings->close_on_backdrop) ? $obj->settings->close_on_backdrop : false; /* ZAPPOPPOP_BG_CLOSE_WHITELIST */
            $obj->settings->close_on_backdrop = in_array($bgc, array(true, 1, '1', 'true'), true);
            unset($obj->settings->module_order); /* order is global (Settings > Module) */
            if (class_exists('ZapPopPop_Modules_Engine')) { ZapPopPop_Modules_Engine::sanitize_save($obj->settings); }
        }
        $obj  = ZapPopPop_Sanitizer::anim_payload(ZapPopPop_Sanitizer::popup_payload($obj));
        return $obj;
    }

    public function save() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized user capability.', 'zappoppop' ) ), 403 );
            wp_die();
        }
        $zappoppop_verified = check_ajax_referer( 'zappoppop_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', '_ajax_nonce', false )
            || check_ajax_referer( 'zappoppop_admin', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', 'security', false )
            || check_ajax_referer( 'zappoppop_builder_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_admin_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_settings_nonce', 'nonce', false );
        if ( ! $zappoppop_verified ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid security token.', 'zappoppop' ) ), 403 );
            wp_die();
        }

        $this->guard();

        $s = get_option('zappoppop_settings', array());
        if (is_array($s) && array_key_exists('builder_save_template', $s) && empty($s['builder_save_template'])) {
            wp_send_json_error(array('message' => __('Save As Template is turned off in Settings > Builder.', 'zappoppop')));
        }

        $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        if ($name === '') {
            wp_send_json_error(array('message' => __('Please enter a popup name.', 'zappoppop')));
        }
        $desc  = isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : '';
        $image = isset($_POST['image']) ? esc_url_raw(wp_unslash($_POST['image'])) : '';

        $raw = ZapPopPop_Sanitizer::post_json_string('data');
        $obj = json_decode($raw);
        if (!is_object($obj)) {
            wp_send_json_error(array('message' => __('Malformed popup definition.', 'zappoppop')));
        }
        $obj = self::sanitize_object($obj);
        $json = wp_json_encode($obj);
        if (!is_string($json) || $json === '') {
            wp_send_json_error(array('message' => __('Could not encode template.', 'zappoppop')));
        }

        // Recompute counter + size server-side (never trust the client).
        $d       = json_decode($json, true);
        $canv    = array();
        if (isset($d['canvases']) && is_array($d['canvases'])) { $canv = $d['canvases']; }
        elseif (isset($d['screens']) && is_array($d['screens'])) { $canv = $d['screens']; }
        $counts  = array();
        $preview = array();
        $first   = true;
        foreach ($canv as $list) {
            if (!is_array($list)) { continue; }
            foreach ($list as $el) {
                if (!is_array($el)) { continue; }
                $type = isset($el['type']) ? sanitize_key((string) $el['type']) : 'element';
                if ($type === '') { $type = 'element'; }
                $counts[$type] = isset($counts[$type]) ? $counts[$type] + 1 : 1;
                if ($first && count($preview) < 60) {
                    $preview[] = array(
                        'type'   => $type,
                        'left'   => isset($el['left']) ? intval($el['left']) : 0,
                        'top'    => isset($el['top']) ? intval($el['top']) : 0,
                        'width'  => isset($el['width']) ? intval($el['width']) : 100,
                        'height' => isset($el['height']) ? intval($el['height']) : 40,
                    );
                }
            }
            $first = false;
        }
        $meta = (isset($d['canvasMeta'][1]) && is_array($d['canvasMeta'][1])) ? $d['canvasMeta'][1] : ((isset($d['canvasMeta']['1']) && is_array($d['canvasMeta']['1'])) ? $d['canvasMeta']['1'] : array());
        $w = isset($meta['width']) ? max(100, intval($meta['width'])) : 640;
        $h = isset($meta['height']) ? max(100, intval($meta['height'])) : 400;

        $all = $this->all();
        if (count($all) >= 200) {
            wp_send_json_error(array('message' => __('Template limit reached (200). Delete some templates first.', 'zappoppop')));
        }
        $cat = isset($_POST['category']) ? sanitize_key(wp_unslash($_POST['category'])) : 'custom';
        $valid = array();
        foreach (self::get_categories() as $c) { $valid[] = $c['slug']; }
        if (!in_array($cat, $valid, true)) { $cat = 'custom'; }
        $id = 'user-' . substr(md5(uniqid('', true)), 0, 10);
        $all[$id] = array(
            'id'          => $id,
            'title'       => $name,
            'description' => $desc,
            'image'       => $image,
            'category'    => $cat,
            'counts'      => $counts,
            'total'       => array_sum($counts),
            'width'       => $w,
            'height'      => $h,
            'elements'    => $preview,
            'data'        => $json,
            'created'     => time(),
        );
        update_option(self::OPT, $all, false);

        wp_send_json_success(array(
            'id'      => $id,
            'message' => __('Template saved to Popups Library!', 'zappoppop'),
            'library' => admin_url('admin.php?page=zappoppop-library'),
        ));
    }

    public function use_template() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized user capability.', 'zappoppop' ) ), 403 );
            wp_die();
        }
        $zappoppop_verified = check_ajax_referer( 'zappoppop_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', '_ajax_nonce', false )
            || check_ajax_referer( 'zappoppop_admin', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', 'security', false )
            || check_ajax_referer( 'zappoppop_builder_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_admin_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_settings_nonce', 'nonce', false );
        if ( ! $zappoppop_verified ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid security token.', 'zappoppop' ) ), 403 );
            wp_die();
        }

        $this->guard();
        global $wpdb;
        $id  = isset($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
        $all = $this->with_presets();
        if ($id === '' || !isset($all[$id])) {
            wp_send_json_error(array('message' => __('Template not found.', 'zappoppop')));
        }
        $t    = $all[$id];
        if (!class_exists('ZapPopPop_Template_Media')) {
            require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-template-media.php';
        }
        $zappoppop_media = ZapPopPop_Template_Media::localize($t['data'], $id);
        $t['data']      = $zappoppop_media['json'];
        $t['data']      = self::hide_missing_labels($t['data']);
        $base = sanitize_title($t['title']);
        $base = rtrim(substr($base === '' ? 'popup' : $base, 0, 29), '-');
        if ($base === '') { $base = 'popup'; }
        $uid = '';
        for ($i = 0; $i < 30; $i++) {
            $cand = $base . '-' . strtolower(wp_generate_password(6, false, false));
            if (!$wpdb->get_var($wpdb->prepare("SELECT COUNT(1) FROM {$wpdb->prefix}zappoppop_items WHERE uid = %s", $cand))) {
                $uid = $cand;
                break;
            }
        }
        if ($uid === '') {
            wp_send_json_error(array('message' => __('Could not generate a unique UID.', 'zappoppop')));
        }
        $ok = $wpdb->insert($wpdb->prefix . 'zappoppop_items', array(
            'uid'    => $uid,
            'title'  => $t['title'],
            'data'   => $t['data'],
            'status' => 'draft',
        ), array('%s', '%s', '%s', '%s'));
        if ($ok === false) {
            wp_send_json_error(array('message' => __('Database error while creating popup.', 'zappoppop')));
        }
        wp_send_json_success(array(
            'uid'      => $uid,
            'media'    => (int) $zappoppop_media['count'],
            'redirect' => admin_url('admin.php?page=zappoppop-builder&uid=' . rawurlencode($uid)),
        ));
    }

    public function delete() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized user capability.', 'zappoppop' ) ), 403 );
            wp_die();
        }
        $zappoppop_verified = check_ajax_referer( 'zappoppop_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', '_ajax_nonce', false )
            || check_ajax_referer( 'zappoppop_admin', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', 'security', false )
            || check_ajax_referer( 'zappoppop_builder_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_admin_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_settings_nonce', 'nonce', false );
        if ( ! $zappoppop_verified ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid security token.', 'zappoppop' ) ), 403 );
            wp_die();
        }

        $this->guard();
        $id  = isset($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
        if (strpos($id, 'preset-') === 0) { /* ZAPPOPPOP_PRESET_HIDE: bundled template -> hide it, keep the plugin files */
            if (!class_exists('ZapPopPop_Library_Presets')) { require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-library-presets.php'; }
            $zappoppop_presets = ZapPopPop_Library_Presets::all();
            if (!isset($zappoppop_presets[$id])) { wp_send_json_error(array('message' => __('Template not found.', 'zappoppop'))); }
            ZapPopPop_Library_Presets::hide($id);
            wp_send_json_success(array('message' => __('Template deleted.', 'zappoppop')));
        }
        $all = $this->all();
        if ($id === '' || !isset($all[$id])) {
            wp_send_json_error(array('message' => __('Template not found.', 'zappoppop')));
        }
        unset($all[$id]);
        update_option(self::OPT, $all, false);
        wp_send_json_success(array('message' => __('Template deleted.', 'zappoppop')));
    }

    /** Bring back every deleted bundled template. */
    public function restore_presets() {
        $this->guard();
        if (!class_exists('ZapPopPop_Library_Presets')) { require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-library-presets.php'; }
        ZapPopPop_Library_Presets::restore_all();
        wp_send_json_success(array('message' => __('Templates restored.', 'zappoppop')));
    }

    /** Stage a saved template so the real frontend renderer can show it (admins only). */
    /* ZPP_TPL_HIDE_LABELS: library templates predate Hide Label (a missing value means "show"), so form layers without an explicit value start hidden in template preview and Use Template. Existing popups are not touched. */
    public static function hide_missing_labels($data) {
        $was_string = is_string($data);
        $arr = $was_string ? json_decode($data, true) : $data;
        if (!is_array($arr)) { return $data; }
        $types = array('text', 'email', 'number', 'phone', 'textarea', 'select', 'multiselect', 'radio', 'checkbox', 'checkboxgroup', 'date', 'time', 'upload', 'password', 'imageselect', 'tile', 'rating');
        $walk = function (&$node) use (&$walk, $types) {
            if (!is_array($node)) { return; }
            if (isset($node['type']) && is_string($node['type']) && in_array(strtolower($node['type']), $types, true) && !array_key_exists('showFieldLabel', $node)) {
                $node['showFieldLabel'] = false;
            }
            foreach ($node as &$child) { if (is_array($child)) { $walk($child); } }
            unset($child);
        };
        $walk($arr);
        return $was_string ? wp_json_encode($arr) : $arr;
    }

    public function preview() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized user capability.', 'zappoppop' ) ), 403 );
            wp_die();
        }
        $zappoppop_verified = check_ajax_referer( 'zappoppop_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', '_ajax_nonce', false )
            || check_ajax_referer( 'zappoppop_admin', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', 'security', false )
            || check_ajax_referer( 'zappoppop_builder_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_admin_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_settings_nonce', 'nonce', false );
        if ( ! $zappoppop_verified ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid security token.', 'zappoppop' ) ), 403 );
            wp_die();
        }

        $this->guard();
        $id  = isset($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
        $all = $this->with_presets();
        if ($id === '' || !isset($all[$id]) || empty($all[$id]['data'])) {
            wp_send_json_error(array('message' => __('Template not found.', 'zappoppop')));
        }
        $decoded = json_decode($all[$id]['data'], true);
        if (!is_array($decoded)) {
            wp_send_json_error(array('message' => __('Template data is damaged.', 'zappoppop')));
        }
        $decoded = self::hide_missing_labels($decoded);
        $uid = sanitize_key('tpl-' . $id);
        /* Same key scheme as ZapPopPop_Front_Preview::transient_key() */
        set_transient('zappoppop_prev_' . get_current_user_id() . '_' . md5($uid), wp_json_encode($decoded), HOUR_IN_SECONDS);
        $url = add_query_arg(array(
            'zappoppop_preview' => $uid,
            'zappoppop_draft'   => 1,
            'zappoppop_t'       => time(),
        ), home_url('/'));
        wp_send_json_success(array(
            'uid'       => $uid,
            'frame_url' => add_query_arg('zappoppop_frame', 1, $url),
        ));
    }

    const CATS_OPT  = 'zappoppop_library_categories';
    const ALIAS_OPT = 'zappoppop_library_cat_aliases'; /* ZPP_CAT_ALIAS: old slug => new slug after a rename */

    /** Old => new category slugs (so premade cards that still use an old slug land in the renamed category). */
    public static function category_aliases() {
        $a = get_option(self::ALIAS_OPT, array());
        $out = array();
        if (is_array($a)) {
            foreach ($a as $k => $v) {
                $k = sanitize_key((string) $k);
                $v = is_scalar($v) ? sanitize_key((string) $v) : '';
                if ($k !== '' && $v !== '' && $k !== $v) { $out[$k] = $v; }
            }
        }
        return $out;
    }

    /** Applies slug renames: moves saved templates and records aliases for premade (file based) templates. */
    private static function apply_cat_renames($renames, $cats) {
        if (empty($renames)) { return; }
        $valid = array();
        foreach ($cats as $c) { $valid[$c['slug']] = 1; }
        $saved = get_option(self::OPT, array());
        if (is_array($saved)) {
            $changed = false;
            foreach ($saved as $id => $t) {
                if (is_array($t) && isset($t['category']) && is_string($t['category']) && isset($renames[$t['category']])) {
                    $saved[$id]['category'] = $renames[$t['category']];
                    $changed = true;
                }
            }
            if ($changed) { update_option(self::OPT, $saved, false); }
        }
        $al = self::category_aliases();
        foreach ($al as $k => $v) {
            if (isset($renames[$v])) { $al[$k] = $renames[$v]; }
        }
        foreach ($renames as $old => $new) { $al[$old] = $new; }
        foreach ($al as $k => $v) {
            if ($k === $v || isset($valid[$k]) || !isset($valid[$v])) { unset($al[$k]); }
        }
        if (empty($al)) { delete_option(self::ALIAS_OPT); } else { update_option(self::ALIAS_OPT, $al, false); }
    }

    /* ZPP_TITLE_CATS_BUILTIN: categories that the title-based grouping of bundled templates lands in */
    public static function title_categories() {
        return array(
            array('slug' => 'business', 'label' => __('Business & Services', 'zappoppop')),
            array('slug' => 'fashion',  'label' => __('Fashion & Retail', 'zappoppop')),
            array('slug' => 'festive',  'label' => __('Festive & Seasonal', 'zappoppop')),
            array('slug' => 'gaming',   'label' => __('Gaming & Esports', 'zappoppop')),
            array('slug' => 'sports',   'label' => __('Sports & Fitness', 'zappoppop')),
            array('slug' => 'scenes',   'label' => __('Scenes & Fantasy', 'zappoppop')),
        );
    }

    public static function default_categories() {
        return array(
            array('slug' => 'lead-gen',     'label' => __('Lead Generation', 'zappoppop')),
            array('slug' => 'ecommerce',    'label' => __('E-Commerce & Coupons', 'zappoppop')),
            array('slug' => 'business',     'label' => __('Business & Services', 'zappoppop')),
            array('slug' => 'fashion',      'label' => __('Fashion & Retail', 'zappoppop')),
            array('slug' => 'festive',      'label' => __('Festive & Seasonal', 'zappoppop')),
            array('slug' => 'gaming',       'label' => __('Gaming & Esports', 'zappoppop')),
            array('slug' => 'sports',       'label' => __('Sports & Fitness', 'zappoppop')),
            array('slug' => 'scenes',       'label' => __('Scenes & Fantasy', 'zappoppop')),
            array('slug' => 'gamified',     'label' => __('Gamified & Interactive', 'zappoppop')),
            array('slug' => 'feedback',     'label' => __('Surveys & Feedback', 'zappoppop')),
            array('slug' => 'announcement', 'label' => __('Announcements', 'zappoppop')),
            array('slug' => 'custom',       'label' => __('My Templates', 'zappoppop')),
        );
    }

    /** Ordered filter categories (excluding the fixed "All" pill). */
    public static function get_categories() {
        $c = get_option(self::CATS_OPT, null);
        if (!is_array($c) || empty($c)) {
            return self::default_categories();
        }
        $out = array();
        $has_custom = false;
        foreach ($c as $r) {
            if (!is_array($r) || empty($r['slug']) || !isset($r['label']) || $r['label'] === '') { continue; }
            if ($r['slug'] === 'custom') { $has_custom = true; }
            $out[] = array('slug' => (string) $r['slug'], 'label' => (string) $r['label']);
        }
        /* ZPP_TITLE_CATS_MERGE: one-time, add the new built-in categories to a list saved before they existed (later deletes stick) */
        if ((int) get_option('zappoppop_library_cats_v', 0) < 2 && is_admin()) {
            $have = array();
            foreach ($out as $r) { $have[$r['slug']] = 1; }
            $add = array();
            foreach (self::title_categories() as $r) { if (!isset($have[$r['slug']])) { $add[] = $r; } }
            if ($add) {
                $head = array(); $tail = array();
                foreach ($out as $r) { if ($r['slug'] === 'custom') { $tail[] = $r; } else { $head[] = $r; } }
                $out = array_merge($head, $add, $tail);
                update_option(self::CATS_OPT, $out, false);
            }
            update_option('zappoppop_library_cats_v', 2, false);
        }
        if (!$has_custom) {
            $out[] = array('slug' => 'custom', 'label' => __('My Templates', 'zappoppop'));
        }
        return $out;
    }

    public function save_categories() {
        $this->guard();
        $raw = ZapPopPop_Sanitizer::request_json('cats');
        if (!is_array($raw)) {
            wp_send_json_error(array('message' => __('Malformed category list.', 'zappoppop')));
        }
        $out  = array();
        $seen = array();
        $renames = array();
        foreach (array_slice($raw, 0, 30) as $r) {
            if (!is_array($r)) { continue; }
            $label = isset($r['label']) && is_scalar($r['label']) ? sanitize_text_field((string) $r['label']) : '';
            $label = function_exists('mb_substr') ? mb_substr($label, 0, 40) : substr($label, 0, 40);
            if ($label === '') { continue; }
            $slug = isset($r['slug']) && is_scalar($r['slug']) ? sanitize_key((string) $r['slug']) : '';
            $orig = isset($r['orig']) && is_scalar($r['orig']) ? sanitize_key((string) $r['orig']) : '';
            if ($slug === '' && $orig !== '') { $slug = $orig; }
            if ($orig === 'custom') { $slug = 'custom'; } elseif ($slug === 'custom') { $slug = 'custom-cat'; }
            if ($slug === '') { $slug = sanitize_title($label); }
            if ($slug === '') { $slug = 'cat'; }
            if ($slug === 'all') { $slug = 'all-cat'; }
            $base = $slug;
            $i = 2;
            while (isset($seen[$slug])) { $slug = $base . '-' . $i; $i++; }
            $seen[$slug] = 1;
            if ($orig !== '' && $orig !== $slug) { $renames[$orig] = $slug; }
            $out[] = array('slug' => $slug, 'label' => $label);
        }
        if (!isset($seen['custom'])) {
            $out[] = array('slug' => 'custom', 'label' => __('My Templates', 'zappoppop'));
        }
        update_option(self::CATS_OPT, $out, false);
        self::apply_cat_renames($renames, $out);
        wp_send_json_success(array('cats' => $out, 'message' => __('Categories saved.', 'zappoppop')));
    }

    public function get_one() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized user capability.', 'zappoppop' ) ), 403 );
            wp_die();
        }
        $zappoppop_verified = check_ajax_referer( 'zappoppop_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', '_ajax_nonce', false )
            || check_ajax_referer( 'zappoppop_admin', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', 'security', false )
            || check_ajax_referer( 'zappoppop_builder_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_admin_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_settings_nonce', 'nonce', false );
        if ( ! $zappoppop_verified ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid security token.', 'zappoppop' ) ), 403 );
            wp_die();
        }

        $this->guard();
        $id  = isset($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
        $all = $this->all();
        if ($id === '' || !isset($all[$id])) {
            wp_send_json_error(array('message' => __('Template not found.', 'zappoppop')));
        }
        $t = $all[$id];
        wp_send_json_success(array(
            'id'          => $id,
            'title'       => isset($t['title']) ? $t['title'] : '',
            'description' => isset($t['description']) ? $t['description'] : '',
            'image'       => isset($t['image']) ? $t['image'] : '',
            'category'    => (isset($t['category']) && $t['category'] !== '') ? $t['category'] : 'custom',
            'counts'      => isset($t['counts']) && is_array($t['counts']) ? $t['counts'] : array(),
            'total'       => isset($t['total']) ? (int) $t['total'] : 0,
            'width'       => isset($t['width']) ? (int) $t['width'] : 640,
            'height'      => isset($t['height']) ? (int) $t['height'] : 400,
        ));
    }

    public function update_info() {
        $this->guard();
        $id  = isset($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
        $all = $this->all();
        if ($id === '' || !isset($all[$id])) {
            wp_send_json_error(array('message' => __('Template not found.', 'zappoppop')));
        }
        $name = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
        if ($name === '') {
            wp_send_json_error(array('message' => __('Please enter a popup name.', 'zappoppop')));
        }
        $valid = array();
        foreach (self::get_categories() as $c) { $valid[] = $c['slug']; }
        $cat = isset($_POST['category']) ? sanitize_key(wp_unslash($_POST['category'])) : 'custom';
        if (!in_array($cat, $valid, true)) { $cat = 'custom'; }
        $all[$id]['title']       = $name;
        $all[$id]['description'] = isset($_POST['description']) ? sanitize_textarea_field(wp_unslash($_POST['description'])) : '';
        $all[$id]['image']       = isset($_POST['image']) ? esc_url_raw(wp_unslash($_POST['image'])) : '';
        $all[$id]['category']    = $cat;
        update_option(self::OPT, $all, false);
        wp_send_json_success(array('message' => __('Template updated.', 'zappoppop')));
    }

    /** Returns a portable template JSON (drop-in format for /library-presets/). */
    public function download() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Unauthorized user capability.', 'zappoppop' ) ), 403 );
            wp_die();
        }
        $zappoppop_verified = check_ajax_referer( 'zappoppop_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', '_ajax_nonce', false )
            || check_ajax_referer( 'zappoppop_admin', 'nonce', false )
            || check_ajax_referer( 'zappoppop_nonce', 'security', false )
            || check_ajax_referer( 'zappoppop_builder_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_admin_nonce', 'nonce', false )
            || check_ajax_referer( 'zappoppop_settings_nonce', 'nonce', false );
        if ( ! $zappoppop_verified ) {
            wp_send_json_error( array( 'message' => esc_html__( 'Invalid security token.', 'zappoppop' ) ), 403 );
            wp_die();
        }

        $this->guard();
        $id  = isset($_POST['id']) ? sanitize_key(wp_unslash($_POST['id'])) : '';
        $all = method_exists($this, 'with_presets') ? $this->with_presets() : $this->all();
        if ($id === '' || !isset($all[$id]) || empty($all[$id]['data'])) {
            wp_send_json_error(array('message' => __('Template not found.', 'zappoppop')));
        }
        $t    = $all[$id];
        $zappoppop_locked = apply_filters('zappoppop_library_locked_ids', array()); /* ZPP_LIB_LOCKED */
        if (!empty($t['no_download']) || (is_array($zappoppop_locked) && in_array($id, array_map('strval', $zappoppop_locked), true))) {
            wp_send_json_error(array('message' => __('Download is disabled for this template.', 'zappoppop')), 403);
        }
        $data = json_decode($t['data']);
        if (!is_object($data)) {
            wp_send_json_error(array('message' => __('Template data is damaged.', 'zappoppop')));
        }
        if (!class_exists('ZapPopPop_Template_Bundle')) { require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-template-bundle.php'; } /* ZPP_REQUIRES */
        $payload = array(
            'template' => array(
                'title'       => isset($t['title']) ? (string) $t['title'] : '',
                'description' => isset($t['description']) ? (string) $t['description'] : '',
                'category'    => (isset($t['category']) && $t['category'] !== '') ? (string) $t['category'] : 'custom',
                'image'       => isset($t['image']) ? (string) $t['image'] : '',
                'version'     => '1.0.0', /* ZPP_STORE_READY */
                'added'       => gmdate('Y-m-d'),
                'requires'    => ZapPopPop_Template_Bundle::requires($data),
            ),
            'data' => $data,
        );
        $json = wp_json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json) || $json === '') {
            wp_send_json_error(array('message' => __('Could not encode template.', 'zappoppop')));
        }
        $name = sanitize_title(isset($t['title']) ? $t['title'] : '');
        wp_send_json_success(array(
            'filename' => ($name !== '' ? $name : 'template') . '-zappoppop-template.json',
            'payload'  => $json,
        ));
    }

    /** ZPP_AUTO_THUMB: stores the canvas picture taken by Save As Template (PNG only, size and type checked, uploads/zappoppop-templates/thumbs/). */
    public function thumb() {
        $this->guard();
        $s = get_option('zappoppop_settings', array());
        if (is_array($s) && array_key_exists('builder_auto_thumbnail', $s) && empty($s['builder_auto_thumbnail'])) {
            wp_send_json_error(array('message' => __('Auto Thumbnail is turned off in Settings > Builder.', 'zappoppop')));
        }
        $raw = isset($_POST['png']) ? sanitize_text_field(wp_unslash($_POST['png'])) : '';
        if ($raw === '' || strlen($raw) > 4200000 || !preg_match('#^data:image/png;base64,([A-Za-z0-9+/]+={0,2})$#', $raw, $m)) {
            wp_send_json_error(array('message' => __('The thumbnail is not a valid PNG image.', 'zappoppop')));
        }
        $bytes = base64_decode($m[1], true);
        if (!is_string($bytes) || strlen($bytes) < 100 || strlen($bytes) > 3145728) {
            wp_send_json_error(array('message' => __('The thumbnail is empty or too large.', 'zappoppop')));
        }
        if (!class_exists('ZapPopPop_Template_Bundle')) {
            require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-template-bundle.php';
        }
        $info = /* phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- invalid image data must not raise a warning */ @getimagesizefromstring($bytes);
        if (!ZapPopPop_Template_Bundle::valid_image_bytes($bytes, 'png') || !is_array($info) || empty($info['mime']) || $info['mime'] !== 'image/png' || (int) $info[0] < 20 || (int) $info[1] < 20 || (int) $info[0] > 2000 || (int) $info[1] > 2000) {
            wp_send_json_error(array('message' => __('The thumbnail is not a valid PNG image.', 'zappoppop')));
        }
        $name = sanitize_title(isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '');
        $name = ($name !== '' ? substr($name, 0, 40) : 'template') . '-thumb-' . strtolower(wp_generate_password(6, false)) . '.png';
        $res  = ZapPopPop_Template_Bundle::store('thumbs', $name, $bytes);
        if (!is_array($res) || empty($res['url'])) {
            wp_send_json_error(array('message' => __('The thumbnail could not be saved to the uploads folder.', 'zappoppop')));
        }
        wp_send_json_success(array('url' => esc_url_raw($res['url'])));
    }

    /** Saved templates + premade files from /library-presets/ (premade are read-only, never written back). */
    private function with_presets() {
        if (!class_exists('ZapPopPop_Library_Presets')) {
            require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-library-presets.php';
        }
        return $this->all() + ZapPopPop_Library_Presets::all();
    }
}
