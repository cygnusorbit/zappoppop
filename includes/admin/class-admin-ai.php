<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * "AI & MCP" admin page: switch AI access on or off, and create draft popups from a pasted AI spec.
 * Core, free. Pro may add a built-in generator through the zappoppop_ai_page_sections action.
 */
class ZapPopPop_Admin_Ai {
    const PAGE  = 'zappoppop-ai';
    const NONCE = 'zappoppop_ai';

    public function __construct() {
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_menu', array($this, 'register_menu'), 99);
        add_filter('zappoppop_bar_links', array($this, 'bar_link'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue'), 20);
        add_action('wp_ajax_zappoppop_ai_toggle', array($this, 'ajax_toggle'));
        add_action('wp_ajax_zappoppop_ai_spec', array($this, 'ajax_spec'));
        add_action('wp_ajax_zappoppop_ai_platform_save', array($this, 'ajax_platform')); /* ZPP_AI_PROV */
        add_action('wp_ajax_zappoppop_ai_dismiss_pro', array($this, 'ajax_dismiss_pro')); /* ZPP_AI_PRO_LABEL */
        add_action('zappoppop_library_ai_slot', array($this, 'render_library_hint')); /* ZPP_AI_LIB */
        add_action('admin_enqueue_scripts', array($this, 'enqueue_library'));
    }

    public function register_settings() {
        register_setting('zappoppop_ai', ZapPopPop_Ai_Spec::OPT_ACCESS, array(
            'type' => 'boolean', 'default' => 1, 'sanitize_callback' => array('ZapPopPop_Ai_Spec', 'sanitize_access'), 'show_in_rest' => false,
        ));
        register_setting('zappoppop_ai', ZapPopPop_Ai_Spec::OPT_STATS, array(
            'type' => 'object', 'default' => array(), 'sanitize_callback' => array('ZapPopPop_Ai_Spec', 'sanitize_stats'), 'show_in_rest' => false,
        ));
        register_setting('zappoppop_ai', ZapPopPop_Ai_Providers::OPT_PLATFORM, array('type' => 'object', 'default' => array(), 'sanitize_callback' => array('ZapPopPop_Ai_Providers', 'sanitize_settings'), 'show_in_rest' => false)); /* ZPP_AI_PROV_REG */
        register_setting('zappoppop_ai', ZapPopPop_Ai_Providers::OPT_KEYS, array('type' => 'object', 'default' => array(), 'sanitize_callback' => array('ZapPopPop_Ai_Providers', 'sanitize_keys'), 'show_in_rest' => false));
    }

    public function register_menu() {
        add_submenu_page('zappoppop-dashboard', __('AI & MCP', 'zappoppop'), __('AI & MCP', 'zappoppop'), 'manage_options', self::PAGE, array($this, 'render'));
    }

    public function bar_link($links) {
        $out = array();
        foreach ((array) $links as $l) {
            $out[] = $l;
            if (isset($l[0]) && $l[0] === 'zappoppop-theme') {
                $out[] = array(self::PAGE, __('AI & MCP', 'zappoppop'), 'zpp-ico-robot');
            }
        }
        return $out;
    }

    public function render() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have sufficient permissions to access this page.', 'zappoppop'));
        }
        include ZAPPOPPOP_PATH . 'templates/ai-view.php';
    }

    /* ------------------------------------------------------------------ data for the view */
    /* ZPP_AI_NO_APPPW: core has no connection guide and never asks for an application password. ZapPopPop Pro supplies the MCP setup guide. */

    public static function registered_abilities() {
        if (!function_exists('wp_get_abilities')) { return 0; }
        $n = 0;
        foreach ((array) wp_get_abilities() as $a) {
            $name = is_object($a) && method_exists($a, 'get_name') ? $a->get_name() : '';
            if ($name !== '' && strpos($name, 'zappoppop/') === 0) { $n++; }
        }
        return $n;
    }

    /* ZPP_AI_LIB_METHODS: Popups Library > "Generate with AI" slot (Pro supplies the real card; core shows a dismissible PRO hint). */
    public function render_library_hint() {
        if (!current_user_can('manage_options') || ZapPopPop_Pro_API::is_active() || get_user_meta(get_current_user_id(), 'zappoppop_ai_pro_hint', true)) { return; }
        ?>
        <div class="zpp-ai-slot-card zpp-ai-pro-hint" id="zpp-ai-pro-hint">
            <button type="button" class="zpp-ai-pro-dismiss" id="zpp-ai-pro-dismiss" aria-label="<?php esc_attr_e('Dismiss', 'zappoppop'); ?>" title="<?php esc_attr_e('Dismiss', 'zappoppop'); ?>"><span class="dashicons dashicons-no-alt"></span></button>
            <h3><?php esc_html_e('Generate with AI', 'zappoppop'); ?> <span class="zpp-pro-bullet"><?php esc_html_e('PRO', 'zappoppop'); ?></span></h3>
            <p class="description"><?php esc_html_e('Describe a popup in your own words and let your AI platform design it as a draft, with an automatic layout check. This needs ZapPopPop Pro. Pasting an AI spec stays free.', 'zappoppop'); ?></p>
            <p><a class="button" href="https://zappoppop.com" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Learn about ZapPopPop Pro', 'zappoppop'); ?></a>
                <a class="button-link" href="<?php echo esc_url(admin_url('admin.php?page=' . self::PAGE)); ?>"><?php esc_html_e('AI & MCP settings', 'zappoppop'); ?></a></p>
        </div>
        <?php
    }

    public function enqueue_library($hook) {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- page slug only
        if ($page !== 'zappoppop-library') { return; }
        $ver = defined('ZAPPOPPOP_VERSION') ? ZAPPOPPOP_VERSION : '1.0';
        if (defined('WP_DEBUG') && WP_DEBUG) { $ver .= '.' . time(); }
        wp_enqueue_style('zappoppop-library-ai-css', ZAPPOPPOP_URL . 'admin/css/library/ai-slot.css', array('zappoppop-library-css'), $ver);
        wp_enqueue_script('zappoppop-library-ai-js', ZAPPOPPOP_URL . 'admin/js/library/library-ai.js', array('jquery'), $ver, true);
        wp_localize_script('zappoppop-library-ai-js', 'zappoppopLibAi', array('ajax_url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce(self::NONCE)));
    }

    public function enqueue($hook) {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- page slug only
        if ($page !== self::PAGE) { return; }
        $ver = defined('ZAPPOPPOP_VERSION') ? ZAPPOPPOP_VERSION : '1.0';
        if (defined('WP_DEBUG') && WP_DEBUG) { $ver .= '.' . time(); }
        wp_enqueue_style('dashicons');
        wp_enqueue_style('zappoppop-dashboard-css', ZAPPOPPOP_URL . 'admin/css/dashboard.css', array(), $ver);
        wp_enqueue_style('zappoppop-overview-css', ZAPPOPPOP_URL . 'admin/css/overview.css', array(), $ver);
        wp_enqueue_style('zappoppop-bar-actions-css', ZAPPOPPOP_URL . 'admin/css/bar-actions.css', array('zappoppop-dashboard-css', 'zappoppop-overview-css'), $ver);
        wp_enqueue_style('zappoppop-ai-css', ZAPPOPPOP_URL . 'admin/css/ai.css', array('zappoppop-bar-actions-css', 'zappoppop-theme-global-css'), $ver);
        wp_enqueue_script('zappoppop-overview-js', ZAPPOPPOP_URL . 'admin/js/overview.js', array('jquery'), $ver, true);
        wp_enqueue_script('zappoppop-ai-js', ZAPPOPPOP_URL . 'admin/js/ai.js', array('jquery'), $ver, true);
        wp_localize_script('zappoppop-ai-js', 'zappoppopAi', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce(self::NONCE),
            'guide'    => ZapPopPop_Ai_Spec::guide(),
            'providers' => ZapPopPop_Ai_Providers::for_js(), /* ZPP_AI_PROV_JS */
            'example'  => wp_json_encode(ZapPopPop_Ai_Spec::example(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'i18n'     => array(
                'copied'   => __('Copied', 'zappoppop'),
                'copyfail' => __('Copy failed. Select the text and copy it manually.', 'zappoppop'),
                'empty'    => __('Paste the AI spec first.', 'zappoppop'),
                'valid'    => __('The spec is valid.', 'zappoppop'),
                'created'  => __('Draft popup created.', 'zappoppop'),
                'open'     => __('Open in builder', 'zappoppop'),
                'saved'    => __('Saved.', 'zappoppop'),
                'error'    => __('Something went wrong. Please try again.', 'zappoppop'),
                'warnings' => __('Warnings', 'zappoppop'),
                /* translators: %s: last characters of the saved API key. */
                'keyEnding' => __('A key ending in %s is saved.', 'zappoppop'), /* ZPP_AI_PROV_I18N */
                /* translators: %s: estimated cost in US dollars. */
                'estCost' => __('About %s per popup (rough estimate: ~4,000 tokens in, ~2,000 out).', 'zappoppop'), /* ZPP_AI_PRICES */
                'recommended' => __('Recommended', 'zappoppop'),
                'noKey'    => __('No key saved yet.', 'zappoppop'),
                'pasteKey' => __('Paste your API key', 'zappoppop'),
            ),
        ));
    }

    /* ------------------------------------------------------------------ AJAX */
    protected function guard() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized action.', 'zappoppop')), 403);
        }
        if (!check_ajax_referer(self::NONCE, 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed. Please refresh the page.', 'zappoppop')), 403);
        }
    }

    public function ajax_toggle() {
        $this->guard();
        $on = isset($_POST['enabled']) ? ZapPopPop_Ai_Spec::sanitize_access(sanitize_text_field(wp_unslash($_POST['enabled']))) : 0;
        update_option(ZapPopPop_Ai_Spec::OPT_ACCESS, $on);
        wp_send_json_success(array('enabled' => (int) $on));
    }

    public function ajax_spec() {
        $this->guard();
        $mode = isset($_POST['mode']) ? sanitize_key(wp_unslash($_POST['mode'])) : 'validate';
        $raw  = ZapPopPop_Sanitizer::post_text('spec'); /* ZAPPOPPOP_P47 */
        if (!is_string($raw) || $raw === '') {
            wp_send_json_error(array('message' => __('Paste the AI spec first.', 'zappoppop')));
        }
        $r = ZapPopPop_Ai_Spec::create_draft($raw, $mode !== 'create');
        $zappoppop_errs  = array_map('sanitize_text_field', array_map('strval', (array) $r['errors']));
        $zappoppop_warns = array_map('sanitize_text_field', array_map('strval', (array) $r['warnings']));
        if (!$r['ok']) {
            wp_send_json_error(array('message' => implode(' ', $zappoppop_errs), 'errors' => $zappoppop_errs, 'warnings' => $zappoppop_warns));
        }
        wp_send_json_success(array('warnings' => $zappoppop_warns, 'uid' => $r['uid'], 'edit_url' => esc_url_raw((string) $r['edit_url'])));
    }

    /* ZPP_AI_PROV_AJAX: save platform, model, custom URL and (optionally) the API key. The key is encrypted and never returned. */
    public function ajax_platform() {
        $this->guard();
        $raw = array(
            'provider'     => isset($_POST['provider']) ? sanitize_key(wp_unslash($_POST['provider'])) : '',
            'model'        => isset($_POST['model']) ? sanitize_text_field(wp_unslash($_POST['model'])) : '',
            'base_url'     => isset($_POST['base_url']) ? trim(esc_url_raw(wp_unslash($_POST['base_url']), array('https', 'http'))) : '',
            'local'        => isset($_POST['local']) ? sanitize_text_field(wp_unslash($_POST['local'])) : '0',
            'max_tokens'   => isset($_POST['max_tokens']) ? absint(wp_unslash($_POST['max_tokens'])) : 0,
            'hourly_limit' => isset($_POST['hourly_limit']) ? absint(wp_unslash($_POST['hourly_limit'])) : 0,
        );
        $all = ZapPopPop_Ai_Providers::all();
        if (!isset($all[$raw['provider']])) {
            wp_send_json_error(array('message' => __('Choose an AI platform first.', 'zappoppop')));
        }
        $s = ZapPopPop_Ai_Providers::sanitize_settings($raw);
        if (!empty($all[$s['provider']]['custom']) && $raw['base_url'] !== '' && $s['base_url'] === '') {
            wp_send_json_error(array('message' => __('The base URL must be https (or http://localhost with Local model on) and must not contain a login, query or fragment.', 'zappoppop')));
        }
        if (!empty($all[$s['provider']]['custom']) && $s['model'] === '') {
            wp_send_json_error(array('message' => __('Enter a model name.', 'zappoppop')));
        }
        $key = isset($_POST['key']) ? trim((string) wp_unslash($_POST['key'])) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked by ZapPopPop_Ai_Providers::valid_key()
        if (!empty($_POST['clear_key'])) {
            ZapPopPop_Ai_Providers::clear_key($s['provider']);
        } elseif ($key !== '') {
            if (!ZapPopPop_Ai_Providers::crypto_ok()) {
                wp_send_json_error(array('message' => __('This server cannot encrypt keys (PHP sodium is missing).', 'zappoppop')));
            }
            if (!ZapPopPop_Ai_Providers::valid_key($key) || !ZapPopPop_Ai_Providers::save_key($s['provider'], $key)) {
                wp_send_json_error(array('message' => __('That does not look like a valid API key.', 'zappoppop')));
            }
        }
        update_option(ZapPopPop_Ai_Providers::OPT_PLATFORM, $s);
        $ks = ZapPopPop_Ai_Providers::key_state($s['provider']);
        wp_send_json_success(array('settings' => $s, 'has_key' => $ks['has'], 'last4' => $ks['last4']));
    }

    /* ZPP_AI_PRO_LABEL_AJAX: remember (per user) that the Pro hint was dismissed. */
    public function ajax_dismiss_pro() {
        $this->guard();
        update_user_meta(get_current_user_id(), 'zappoppop_ai_pro_hint', 1);
        wp_send_json_success();
    }
}
