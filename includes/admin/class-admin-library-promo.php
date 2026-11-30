<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Popups Library: dismissible hint about the Pro template library (ZPP_LIB_PROMO).
 * Core, free: no remote calls. ZapPopPop Pro supplies the real store templates and hides this hint.
 */
class ZapPopPop_Admin_Library_Promo {
    const NONCE = 'zappoppop_lib_promo';
    const META  = 'zappoppop_lib_promo_hint';

    public function __construct() {
        add_action('zappoppop_library_promo_slot', array($this, 'render'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue'));
        add_action('wp_ajax_zappoppop_lib_promo_dismiss', array($this, 'ajax_dismiss'));
    }

    protected static function visible() {
        return current_user_can('manage_options')
            && !ZapPopPop_Pro_API::is_active()
            && !get_user_meta(get_current_user_id(), self::META, true);
    }

    public function render() {
        if (!self::visible()) { return; }
        ?>
        <div class="zpp-ai-slot-card zpp-ai-pro-hint" id="zpp-lib-promo">
            <button type="button" class="zpp-ai-pro-dismiss" id="zpp-lib-promo-dismiss" aria-label="<?php esc_attr_e('Dismiss', 'zappoppop'); ?>" title="<?php esc_attr_e('Dismiss', 'zappoppop'); ?>"><span class="dashicons dashicons-no-alt"></span></button>
            <h3><?php esc_html_e('More templates', 'zappoppop'); ?> <span class="zpp-pro-bullet"><?php esc_html_e('PRO', 'zappoppop'); ?></span></h3>
            <p class="description"><?php esc_html_e('ZapPopPop Pro adds a growing library of ready-made popups. Pick one and it downloads straight to your site, no zip files to handle. Every template shown here stays free.', 'zappoppop'); ?></p>
            <p><a class="button" href="https://zappoppop.com" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Learn about ZapPopPop Pro', 'zappoppop'); ?></a></p>
        </div>
        <?php
    }

    public function enqueue($hook) {
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- page slug only
        if ($page !== 'zappoppop-library' || !self::visible()) { return; }
        $ver = defined('ZAPPOPPOP_VERSION') ? ZAPPOPPOP_VERSION : '1.0';
        if (defined('WP_DEBUG') && WP_DEBUG) { $ver .= '.' . time(); }
        wp_enqueue_script('zappoppop-library-promo-js', ZAPPOPPOP_URL . 'admin/js/library/library-promo.js', array('jquery'), $ver, true);
        wp_localize_script('zappoppop-library-promo-js', 'zappoppopLibPromo', array('ajax_url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce(self::NONCE)));
    }

    public function ajax_dismiss() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('Unauthorized action.', 'zappoppop')), 403);
        }
        if (!check_ajax_referer(self::NONCE, 'nonce', false)) {
            wp_send_json_error(array('message' => __('Security check failed. Please refresh the page.', 'zappoppop')), 403);
        }
        update_user_meta(get_current_user_id(), self::META, 1);
        wp_send_json_success();
    }
}
