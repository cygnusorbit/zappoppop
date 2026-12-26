<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Registers ZapPopPop abilities with the WordPress Abilities API (WordPress 6.9+).
 *
 * The tools are not offered to MCP bridges by core (the zappoppop_ai_mcp_public filter is false); ZapPopPop Pro turns it on. Every ability runs as the signed-in user and requires
 * manage_options. Nothing here publishes, deletes or changes settings: the only write is creating
 * an INACTIVE draft popup from a validated spec.
 */
class ZapPopPop_Ai_Abilities {
    const CATEGORY = 'zappoppop';

    public function __construct() {
        add_action('wp_abilities_api_categories_init', array($this, 'register_category'));
        add_action('wp_abilities_api_init', array($this, 'register_abilities'));
    }

    public static function available() {
        return function_exists('wp_register_ability');
    }

    public static function allowed() {
        return ZapPopPop_Ai_Spec::enabled() && current_user_can('manage_options');
    }

    public function register_category() {
        if (!function_exists('wp_register_ability_category')) { return; }
        wp_register_ability_category(self::CATEGORY, array(
            'label'       => __('ZapPopPop popups', 'zappoppop'),
            'description' => __('Create and inspect ZapPopPop popups.', 'zappoppop'),
        ));
    }

    /** Names of the abilities this plugin registers (also used by the admin page). */
    public static function names() {
        return array('zappoppop/get-spec-guide', 'zappoppop/list-templates', 'zappoppop/validate-popup-spec', 'zappoppop/create-popup-draft');
    }

    protected function meta($readonly, $idempotent) {
        return array(
            'show_in_rest' => true,
            'mcp'          => array('public' => (bool) apply_filters('zappoppop_ai_mcp_public', false), 'type' => 'tool'), /* ZPP_AI_MCP_FILTER: off in core; Pro turns it on */
            'annotations'  => array('readonly' => $readonly, 'destructive' => false, 'idempotent' => $idempotent),
        );
    }

    public function register_abilities() {
        if (!self::available()) { return; }
        $perm = array(__CLASS__, 'allowed');
        $spec_schema = array(
            'type'       => 'object',
            'properties' => array('spec' => array('type' => 'object', 'description' => 'The popup spec object described by zappoppop/get-spec-guide.')),
            'required'   => array('spec'),
        );
        $result_schema = array(
            'type'       => 'object',
            'properties' => array(
                'ok'       => array('type' => 'boolean'),
                'errors'   => array('type' => 'array', 'items' => array('type' => 'string')),
                'warnings' => array('type' => 'array', 'items' => array('type' => 'string')),
                'uid'      => array('type' => 'string'),
                'edit_url' => array('type' => 'string'),
            ),
        );

        wp_register_ability('zappoppop/get-spec-guide', array(
            'label'               => __('Get the ZapPopPop popup spec guide', 'zappoppop'),
            'description'         => __('Returns the JSON spec format, allowed layer types and design rules to follow before creating a popup. Call this first.', 'zappoppop'),
            'category'            => self::CATEGORY,
            'output_schema'       => array('type' => 'object', 'properties' => array('guide' => array('type' => 'string'))),
            'execute_callback'    => function () { return array('guide' => ZapPopPop_Ai_Spec::guide()); },
            'permission_callback' => $perm,
            'meta'                => $this->meta(true, true),
        ));

        wp_register_ability('zappoppop/list-templates', array(
            'label'               => __('List ZapPopPop library templates', 'zappoppop'),
            'description'         => __('Lists bundled library templates (id, title, category, size) so a new design can avoid repeating an existing concept.', 'zappoppop'),
            'category'            => self::CATEGORY,
            'input_schema'        => array('type' => 'object', 'properties' => array('category' => array('type' => 'string', 'description' => 'Optional category slug filter.'))),
            'output_schema'       => array('type' => 'object', 'properties' => array('templates' => array('type' => 'array'))),
            'execute_callback'    => array(__CLASS__, 'run_list_templates'),
            'permission_callback' => $perm,
            'meta'                => $this->meta(true, true),
        ));

        wp_register_ability('zappoppop/validate-popup-spec', array(
            'label'               => __('Validate a ZapPopPop popup spec', 'zappoppop'),
            'description'         => __('Checks a popup spec without saving anything and returns errors and layout warnings (out of bounds, text that does not fit, overlapping layers).', 'zappoppop'),
            'category'            => self::CATEGORY,
            'input_schema'        => $spec_schema,
            'output_schema'       => $result_schema,
            'execute_callback'    => array(__CLASS__, 'run_validate'),
            'permission_callback' => $perm,
            'meta'                => $this->meta(true, true),
        ));

        wp_register_ability('zappoppop/create-popup-draft', array(
            'label'               => __('Create a ZapPopPop popup draft', 'zappoppop'),
            'description'         => __('Creates an inactive draft popup from a validated spec. The site owner reviews and publishes it in the builder. Returns the builder URL.', 'zappoppop'),
            'category'            => self::CATEGORY,
            'input_schema'        => $spec_schema,
            'output_schema'       => $result_schema,
            'execute_callback'    => array(__CLASS__, 'run_create'),
            'permission_callback' => $perm,
            'meta'                => $this->meta(false, false),
        ));
    }

    public static function run_list_templates($input = null) {
        $cat = is_array($input) && !empty($input['category']) ? sanitize_key($input['category']) : '';
        $rows = array();
        $all = class_exists('ZapPopPop_Library_Presets') ? ZapPopPop_Library_Presets::all() : array();
        foreach ((array) $all as $id => $t) {
            if (!is_array($t)) { continue; }
            $c = isset($t['category']) ? (string) $t['category'] : '';
            if ($cat !== '' && $c !== $cat) { continue; }
            $d = isset($t['data']) ? $t['data'] : array();
            if (is_string($d)) { $d = json_decode($d, true); }
            if (is_object($d)) { $d = json_decode(wp_json_encode($d), true); }
            $d = is_array($d) ? $d : array();
            $box = isset($d['settings']['box']) && is_array($d['settings']['box']) ? $d['settings']['box'] : array();
            $w = isset($box['width']) ? (int) $box['width'] : 0;
            $h = isset($box['height']) ? (int) $box['height'] : 0;
            $rows[] = array('id' => (string) $id, 'title' => isset($t['title']) ? (string) $t['title'] : '', 'category' => $c, 'width' => $w, 'height' => $h);
            if (count($rows) >= 300) { break; }
        }
        return array('templates' => $rows);
    }

    protected static function spec_from($input) {
        return is_array($input) && isset($input['spec']) ? $input['spec'] : null;
    }

    public static function run_validate($input = null) {
        $r = ZapPopPop_Ai_Spec::create_draft(self::spec_from($input), true);
        return array('ok' => $r['ok'], 'errors' => $r['errors'], 'warnings' => $r['warnings'], 'uid' => '', 'edit_url' => '');
    }

    public static function run_create($input = null) {
        $r = ZapPopPop_Ai_Spec::create_draft(self::spec_from($input), false);
        return array('ok' => $r['ok'], 'errors' => $r['errors'], 'warnings' => $r['warnings'], 'uid' => $r['uid'], 'edit_url' => $r['edit_url']);
    }
}
