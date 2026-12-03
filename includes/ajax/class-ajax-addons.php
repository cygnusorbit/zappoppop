<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add-on activation for the Extend page. Installing is done by WordPress itself (wp.updates.installPlugin);
 * this endpoint only activates an add-on that is already installed AND listed in the add-on catalog, so it cannot be
 * used to activate any other plugin. Needs manage_options, activate_plugins and a valid nonce.
 */
class ZapPopPop_Ajax_Addons {

    public function __construct() {
        add_action('wp_ajax_zappoppop_addon_activate', [$this, 'activate']);
        add_action('wp_ajax_zappoppop_addon_deactivate', [$this, 'deactivate']);
        add_action('wp_ajax_zappoppop_addon_remove', [$this, 'remove']); /* ZAPPOPPOP_ADDON_FLOW_V2 */
    }

    protected function verify() {
        if (!current_user_can('manage_options') || !current_user_can('activate_plugins')) {
            wp_send_json_error(['message' => __('Unauthorized action.', 'zappoppop')], 403);
        }
        $nonce = isset($_REQUEST['nonce']) ? sanitize_text_field(wp_unslash($_REQUEST['nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'zappoppop_admin_nonce')) {
            wp_send_json_error(['message' => __('Security check failed. Please refresh the page.', 'zappoppop')], 403);
        }
    }

    public function activate() {
        $this->verify();
        $slug = isset($_POST['slug']) ? sanitize_key(wp_unslash($_POST['slug'])) : '';
        $item = null;
        foreach (ZapPopPop_Addon_Catalog::items() as $it) {
            if ($it['slug'] === $slug) {
                $item = $it;
                break;
            }
        }
        if (!$item) {
            wp_send_json_error(['message' => __('Add-on not found.', 'zappoppop')]);
        }
        $status = ZapPopPop_Addon_Catalog::status($item);
        if ($status === 'missing') {
            wp_send_json_error(['message' => __('Install the add-on first.', 'zappoppop')]);
        }
        if ($status === 'inactive') {
            if (!function_exists('activate_plugin')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            $res = activate_plugin($item['file']);
            if (is_wp_error($res)) {
                wp_send_json_error(['message' => wp_strip_all_tags($res->get_error_message())]);
            }
        }
        if (class_exists('ZapPopPop_Modules')) {
            ZapPopPop_Modules::flush();
        }
        wp_send_json_success(['slug' => $slug, 'status' => 'active', 'message' => __('Add-on activated.', 'zappoppop')]);
    }

    /**
     * ZAPPOPPOP_ADDON_FLOW_V2: full removal of a catalog add-on: uninstall its modules, deactivate the plugin, delete its files.
     * WordPress's own delete_plugins() does the file work (it also runs the add-on's uninstall.php). Catalog add-ons only.
     */
    public function remove() {
        $this->verify();
        if (!ZapPopPop_Addon_Catalog::can_delete()) {
            wp_send_json_error(['message' => __('You cannot delete plugins on this site.', 'zappoppop')], 403);
        }
        $slug = isset($_POST['slug']) ? sanitize_key(wp_unslash($_POST['slug'])) : '';
        $item = null;
        foreach (ZapPopPop_Addon_Catalog::items() as $it) {
            if ($it['slug'] === $slug) {
                $item = $it;
                break;
            }
        }
        if (!$item) {
            wp_send_json_error(['message' => __('Add-on not found.', 'zappoppop')]);
        }
        $status = ZapPopPop_Addon_Catalog::status($item);
        if ($status === 'missing') {
            wp_send_json_error(['message' => __('This add-on is not installed.', 'zappoppop')]);
        }
        $force       = !empty($_POST['force']) && $_POST['force'] !== 'false' && $_POST['force'] !== '0';
        $remove_data = !empty($_POST['remove_data']) && $_POST['remove_data'] !== 'false' && $_POST['remove_data'] !== '0';
        $mod_slugs   = [];
        if ($status === 'active') {
            foreach (ZapPopPop_Addon_Catalog::modules($item) as $mod) {
                $mod_slugs[] = $mod['slug'];
                if ($mod['state'] !== 'installed') {
                    continue;
                }
                $r = ZapPopPop_Modules_Installer::uninstall($mod['slug'], $force, $remove_data);
                if (is_wp_error($r)) {
                    wp_send_json_error(['code' => $r->get_error_code(), 'message' => wp_strip_all_tags($r->get_error_message())]);
                }
            }
        }
        if (!function_exists('deactivate_plugins') || !function_exists('delete_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if (!function_exists('request_filesystem_credentials')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        deactivate_plugins($item['file']);
        $del = delete_plugins([$item['file']]);
        if (is_wp_error($del)) {
            wp_send_json_error(['message' => wp_strip_all_tags($del->get_error_message())]);
        }
        if ($del !== true) {
            wp_send_json_error(['message' => __('WordPress could not delete the files from here (it may need file access). Use Plugins > Delete.', 'zappoppop')]);
        }
        if ($mod_slugs) {
            $st = get_option(ZapPopPop_Modules::STATE_OPT, []);
            if (is_array($st)) {
                foreach ($mod_slugs as $ms) {
                    unset($st[$ms]);
                }
                update_option(ZapPopPop_Modules::STATE_OPT, $st, false);
            }
            $seen = get_option('zappoppop_modules_seen', null);
            if (is_array($seen)) {
                update_option('zappoppop_modules_seen', array_values(array_diff($seen, $mod_slugs)), false);
            }
        }
        if (class_exists('ZapPopPop_Modules')) {
            ZapPopPop_Modules::flush();
        }
        wp_send_json_success(['slug' => $slug, 'message' => __('Add-on uninstalled.', 'zappoppop')]);
    }

    /* ZAPPOPPOP_ADDON_SWITCH: turns an installed add-on off. Same rules as activate(): catalog entries only. */
    public function deactivate() {
        $this->verify();
        $slug = isset($_POST['slug']) ? sanitize_key(wp_unslash($_POST['slug'])) : '';
        $item = null;
        foreach (ZapPopPop_Addon_Catalog::items() as $it) {
            if ($it['slug'] === $slug) {
                $item = $it;
                break;
            }
        }
        if (!$item) {
            wp_send_json_error(['message' => __('Add-on not found.', 'zappoppop')]);
        }
        if (!function_exists('deactivate_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        if (is_multisite() && is_plugin_active_for_network($item['file'])) {
            wp_send_json_error(['message' => __('This add-on is network-activated. Use the Network Plugins screen.', 'zappoppop')]);
        }
        if (ZapPopPop_Addon_Catalog::status($item) === 'active') {
            deactivate_plugins($item['file']);
        }
        if (class_exists('ZapPopPop_Modules')) {
            ZapPopPop_Modules::flush();
        }
        wp_send_json_success(['slug' => $slug, 'status' => 'inactive', 'message' => __('Add-on deactivated.', 'zappoppop')]);
    }
}
