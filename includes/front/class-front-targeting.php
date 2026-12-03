<?php
if (!defined('ABSPATH')) {
    exit;
}

if (!class_exists('ZapPopPop_Security')) {
    require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-security.php';
}

class ZapPopPop_Front_Targeting {

    public function detect_visitor_country() {
        return ZapPopPop_Module_Bridge::visitor_country();
    }

    /** Post types a popup can be limited to (Pages and Posts; filterable). */
    public static function display_post_types() {
        $types = (array) apply_filters('zappoppop_display_post_types', ['page', 'post']);
        $types = array_values(array_filter($types, function ($t) {
            return is_string($t) && post_type_exists($t);
        }));
        return $types ? $types : ['page', 'post'];
    }

    /**
     * Entire Site = every page. Select Page or Post = only the chosen singular pages / posts (and the posts page).
     * A popup's own setting wins; a popup that has none uses Settings > Performance.
     */
    protected function display_scope_allows(array $config) {
        if (class_exists('ZapPopPop_Modules') && !ZapPopPop_Modules::active('acc-display-triggers')) {
            return true;
        }
        $trg = (isset($config['settings']['triggers']) && is_array($config['settings']['triggers'])) ? $config['settings']['triggers'] : [];
        if (isset($trg['display_on'])) {
            $on  = ($trg['display_on'] === 'select') ? 'select' : 'site';
            $ids = isset($trg['display_ids']) ? $trg['display_ids'] : [];
        } else {
            $on  = (zappoppop_get_setting('trigger_scope_default', 'site') === 'select') ? 'select' : 'site';
            $ids = zappoppop_get_setting('trigger_scope_ids', []);
        }
        $ok = true;
        if ($on === 'select') {
            $ids = array_values(array_filter(array_map('absint', (array) $ids)));
            $cur = (is_singular() || is_home()) ? (int) get_queried_object_id() : 0;
            $ok  = ($cur > 0 && in_array($cur, $ids, true));
        }
        return (bool) apply_filters('zappoppop_display_scope_allows', $ok, $on, $ids, $config);
    }

    public function is_eligible($popup) {
        if (!$popup || empty($popup->status) || $popup->status !== 'publish') {
            return false;
        }

        $zappoppop_raw_cfg = !empty($popup->data) ? $popup->data : (!empty($popup->config) ? $popup->config : '');
        $config = $zappoppop_raw_cfg !== '' ? json_decode($zappoppop_raw_cfg, true) : [];
        if (!is_array($config)) {
            $config = [];
        }

        if (class_exists('ZapPopPop_Modules') && !ZapPopPop_Modules::active('acc-targeting')) {
            unset($config['targeting']); /* ZAPPOPPOP_MODULE_GATE */
        }

        // 1. Device Viewport Targeting
        $target_settings = isset($config['targeting']) && is_array($config['targeting']) ? $config['targeting'] : [];
        $devices = isset($target_settings['devices']) ? $target_settings['devices'] : 'all';
        $is_mobile = wp_is_mobile();

        if ($devices === 'desktop' && $is_mobile) {
            return false;
        }
        if ($devices === 'mobile' && !$is_mobile) {
            return false;
        }

        // 2. User Authentication Targeting
        $users = isset($target_settings['users']) ? $target_settings['users'] : 'all';
        if ($users === 'logged_in' && !is_user_logged_in()) {
            return false;
        }
        if ($users === 'logged_out' && is_user_logged_in()) {
            return false;
        }

        /* ZAPPOPPOP_DISPLAY_SCOPE: Display Triggers > Show On (Entire Site / Select Page or Post) */
        if (!$this->display_scope_allows($config)) {
            return false;
        }

        /* Extension modules (Pro) add their own targeting rules, e.g. geo country, visitor authentication, activity period, roles, site area. */
        return (bool) apply_filters('zappoppop_popup_eligible', true, $popup, $config);
    }
}
