<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * ZAPPOPPOP_DISPLAY_SCOPE: search / resolve the pages and posts a popup can be limited to
 * (Display Triggers "Show On" in the builder, and Settings > Performance). Read-only; needs manage_options and a valid nonce.
 */
class ZapPopPop_Ajax_Display_Targets {

    public function __construct() {
        add_action('wp_ajax_zappoppop_display_targets', [$this, 'search']);
    }

    protected function verify() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Unauthorized action.', 'zappoppop')], 403);
        }
        $nonce = isset($_REQUEST['nonce']) ? sanitize_text_field(wp_unslash($_REQUEST['nonce'])) : '';
        foreach (['zappoppop_admin_nonce', 'zappoppop_settings_nonce', 'zappoppop_builder_nonce'] as $action) {
            if (wp_verify_nonce($nonce, $action)) {
                return;
            }
        }
        wp_send_json_error(['message' => __('Security check failed. Please refresh the page.', 'zappoppop')], 403);
    }

    public function search() {
        $this->verify();
        $types = ZapPopPop_Front_Targeting::display_post_types();
        $args  = [
            'post_type'           => $types,
            'post_status'         => ['publish', 'private'],
            'posts_per_page'      => 20,
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
            'orderby'             => 'date',
            'order'               => 'DESC',
        ];
        $ids = isset($_REQUEST['ids']) ? sanitize_text_field(wp_unslash($_REQUEST['ids'])) : '';
        if ($ids !== '') {
            $list = array_slice(array_values(array_unique(array_filter(array_map('absint', explode(',', $ids))))), 0, 200);
            if (!$list) {
                wp_send_json_success(['items' => []]);
            }
            $args['post__in']       = $list;
            $args['posts_per_page'] = count($list);
            $args['orderby']        = 'post__in';
        } else {
            $q = isset($_REQUEST['q']) ? sanitize_text_field(wp_unslash($_REQUEST['q'])) : '';
            if ($q !== '') {
                $args['s'] = $q;
            }
        }
        $items = [];
        foreach ((new WP_Query($args))->posts as $p) {
            $obj     = get_post_type_object($p->post_type);
            $items[] = [
                'id'    => (int) $p->ID,
                'title' => $p->post_title !== '' ? wp_strip_all_tags($p->post_title) : __('(no title)', 'zappoppop'),
                'type'  => $obj ? $obj->labels->singular_name : $p->post_type,
            ];
        }
        wp_send_json_success(['items' => $items]);
    }
}
