<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Sends popup sign-ups to Autopotamus. Built-in module: modules/acc-autopotamus.
 * Talks to Autopotamus through three filters and never touches its classes or tables.
 */
class ZapPopPop_Autopotamus {

    const MODULE    = 'acc-autopotamus';
    const KEY       = 'autopotamus';
    const FORMS_OPT = 'zappoppop_autopotamus_forms';

    /** Element types whose values may leave ZapPopPop => field type given to Autopotamus. Files, passwords, payments and signatures are absent on purpose. */
    const TYPES = array(
        'email' => 'email', 'text' => 'text', 'textfield' => 'text', 'textarea' => 'text', 'number' => 'number', 'slider' => 'number',
        'phone' => 'tel', 'tel' => 'tel', 'date' => 'date', 'time' => 'text', 'select' => 'select', 'dropdown' => 'select',
        'multiselect' => 'multiselect', 'radio' => 'radio', 'radios' => 'radio', 'checkbox' => 'checkbox', 'checkboxes' => 'checkbox',
        'checkboxgroup' => 'checkbox',
    );

    public static function boot() {
        add_action('plugins_loaded', array(__CLASS__, 'register'), 5);
    }

    public static function register() {
        /* The older companion plugin already does all of this: never send a sign-up twice. */
        if (class_exists('ZapPopPop_Autopotamus_Addon', false)) {
            return;
        }
        add_filter('zappoppop_extension_settings_keys', array(__CLASS__, 'add_key'));
        add_filter('zappoppop_module_adoptable_keys', array(__CLASS__, 'add_key'));
        add_filter('zappoppop_handled_settings_keys', array(__CLASS__, 'add_key'));
        add_filter('zappoppop_sanitize_popup_settings', array(__CLASS__, 'sanitize'), 10, 2);
        add_filter('zappoppop_consent_field', array(__CLASS__, 'consent_field'), 10, 2);
        add_action('zappoppop_submission_dispatch', array(__CLASS__, 'dispatch'), 20);
        add_action('zappoppop_after_confirmation', array(__CLASS__, 'after_confirmation'), 20);
        add_action('zappoppop_popup_saved', array(__CLASS__, 'popup_saved'), 10, 3);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'admin_data'), 100);
        add_action('admin_post_zappoppop_autopotamus_match', array(__CLASS__, 'match'));
    }

    public static function add_key($keys) {
        return array_values(array_unique(array_merge((array) $keys, array(self::KEY))));
    }

    /** True unless the module is uninstalled on ZapPopPop > Extend. */
    protected static function runs() {
        return class_exists('ZapPopPop_Modules') && ZapPopPop_Modules::is_installed(self::MODULE);
    }

    /* ------------------------------------------------------------------ settings */

    protected static function clean($raw) {
        $raw   = is_object($raw) ? get_object_vars($raw) : (is_array($raw) ? $raw : array());
        $lists = (isset($raw['lists']) && is_array($raw['lists'])) ? $raw['lists'] : array();
        return array(
            'enable'        => isset($raw['enable']) && in_array($raw['enable'], array(true, 1, '1', 'true'), true),
            'lists'         => array_slice(array_values(array_unique(array_filter(array_map('absint', array_filter($lists, 'is_scalar'))))), 0, 100),
            'consent_field' => (isset($raw['consent_field']) && is_string($raw['consent_field'])) ? sanitize_key($raw['consent_field']) : '',
        );
    }

    public static function sanitize($settings, $ctx) {
        if (!is_object($settings)) {
            return $settings;
        }
        $raw = (is_array($ctx) && isset($ctx['raw'][self::KEY])) ? $ctx['raw'][self::KEY] : array();
        $settings->{self::KEY} = (object) self::clean($raw);
        return $settings;
    }

    protected static function settings($config) {
        $s = (is_array($config) && isset($config['settings'][self::KEY])) ? $config['settings'][self::KEY] : array();
        return self::clean($s);
    }

    public static function consent_field($field, $config) {
        return self::runs() ? self::settings($config)['consent_field'] : $field;
    }

    /* ------------------------------------------------------------------ popup fields */

    /** @return array key => array(key, label, type): every sendable input of the popup, keyed as sign-ups post it. */
    public static function popup_fields($config) {
        $out = array();
        /* only the canvases: popup settings also have "type" keys that are not inputs */
        foreach (array('canvases', 'screens', 'elements') as $root) {
            if (!empty($config[$root])) {
                self::walk($config[$root], $out);
                break;
            }
        }
        return $out;
    }

    protected static function walk($node, array &$out) {
        if (!is_array($node)) {
            return;
        }
        $t = (isset($node['type']) && is_string($node['type'])) ? strtolower(trim($node['type'])) : '';
        if (isset(self::TYPES[$t])) {
            $name = !empty($node['fieldName']) ? $node['fieldName'] : (!empty($node['token']) ? $node['token'] : $t);
            $key  = sanitize_key((string) $name);
            /* same rename as the front renderer, so two unnamed text boxes keep separate keys */
            if ($key === 'text' && $t !== 'email' && ($t === 'text')) {
                $key = 'text_' . substr(sanitize_key((string) (isset($node['id']) ? $node['id'] : '')), -6);
            }
            if ($key !== '' && substr($key, 0, 1) !== '_' && substr($key, -5) !== '_path' && !isset($out[$key])) {
                $label = '';
                foreach (array('name', 'label_text', 'label', 'placeholder') as $p) {
                    if (!empty($node[$p]) && is_string($node[$p])) {
                        $label = trim(wp_strip_all_tags($node[$p]));
                        if ($label !== '') {
                            break;
                        }
                    }
                }
                if ($label === '') {
                    $label = ucwords(str_replace(array('_', '-'), ' ', $key));
                }
                $out[$key] = array('key' => $key, 'label' => substr($label, 0, 60), 'type' => self::TYPES[$t]);
                $choices = self::options_of($node, $t);
                if ($choices) {
                    $out[$key]['options'] = $choices;
                }
            }
        }
        foreach ($node as $child) {
            self::walk($child, $out);
        }
    }

    /** The values a select or radio field can send, read the same way the front end prints them. */
    protected static function options_of(array $node, $t) {
        $radio  = ($t === 'radio' || $t === 'radios');
        $select = ($t === 'select' || $t === 'dropdown' || $t === 'multiselect');
        if (!$radio && !$select) {
            return array();
        }
        $raw = '';
        if (isset($node['optionsList'])) {
            $raw = (string) $node['optionsList'];
        } elseif ($select && isset($node['options'])) {
            $raw = is_array($node['options']) ? implode("\n", $node['options']) : (string) $node['options'];
        }
        $items = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', $raw)), 'strlen'));
        if ($select && count($items) === 1 && strpos($items[0], ',') !== false) {
            $items = array_values(array_filter(array_map('trim', explode(',', $items[0])), 'strlen'));
        }
        if (!$items) {
            if ($radio) {
                $items = array('Choice A', 'Choice B', 'Choice C');
            } else {
                $items = ($t === 'multiselect') ? array('Marketing', 'Design', 'Development') : array('Option 1', 'Option 2', 'Option 3');
            }
        }
        if ($radio) {
            /* "Label|Value": the value is what a sign-up sends */
            foreach ($items as $i => $item) {
                $p = explode('|', $item, 2);
                $items[$i] = (isset($p[1]) && trim($p[1]) !== '') ? trim($p[1]) : trim($p[0]);
            }
        }
        return array_values(array_unique(array_filter(array_map('sanitize_text_field', $items), 'strlen')));
    }

    /* ------------------------------------------------------------------ Autopotamus */

    /** @return array|null lists offered by Autopotamus, null when it is not active. */
    protected static function options() {
        $o = apply_filters('autopotamus_lead_options', null);
        if (!is_array($o)) {
            return null;
        }
        $lists = array();
        foreach ((isset($o['lists']) && is_array($o['lists'])) ? $o['lists'] : array() as $l) {
            if (is_array($l) && !empty($l['id']) && isset($l['name']) && is_scalar($l['name'])) {
                $lists[] = array('id' => absint($l['id']), 'name' => sanitize_text_field((string) $l['name']));
            }
        }
        return $lists;
    }

    public static function dispatch($ctx) {
        self::send($ctx, is_array($ctx) && empty($ctx['double_optin']));
    }

    public static function after_confirmation($ctx) {
        self::send($ctx, true);
    }

    /** Never lets a failure reach the visitor's thank-you response. */
    protected static function send($ctx, $confirmed) {
        try {
            if (!self::runs() || !is_array($ctx) || self::options() === null) {
                return;
            }
            $config = (isset($ctx['config']) && is_array($ctx['config'])) ? $ctx['config'] : array();
            if (!self::settings($config)['enable']) {
                return;
            }
            $lead = self::lead($ctx, $config, $confirmed);
            if ($lead === null) {
                return;
            }
            $result = apply_filters('autopotamus_capture_lead', null, $lead);
            if (is_wp_error($result) && $result->get_error_code() !== 'exists') {
                self::log($lead['source_id'], (string) $result->get_error_code());
            }
        } catch (\Throwable $e) {
            self::log(isset($ctx['submission_id']) ? (string) absint($ctx['submission_id']) : '0', get_class($e));
        }
    }

    /** The error code only: a message could carry the visitor's address. */
    protected static function log($submission_id, $code) {
        if (function_exists('zappoppop_log_event')) {
            zappoppop_log_event('autopotamus_error', sprintf('Autopotamus did not accept sign-up #%1$s (%2$s)', $submission_id, sanitize_key($code)));
        }
    }

    protected static function lead(array $ctx, array $config, $confirmed) {
        $email = isset($ctx['email']) ? sanitize_email((string) $ctx['email']) : '';
        $sid   = isset($ctx['submission_id']) ? absint($ctx['submission_id']) : 0;
        if ($email === '' || !is_email($email) || !$sid) {
            return null;
        }
        $fields = (isset($ctx['fields']) && is_array($ctx['fields'])) ? $ctx['fields'] : array();
        /* Allow-list by the popup's own inputs: after_confirmation hands over the whole stored row, IP included. */
        $values = array();
        $inputs = self::popup_fields($config);
        $dates  = self::date_formats($config);
        foreach (array_intersect_key($fields, $inputs) as $k => $v) {
            $values[$k] = is_array($v) ? array_map('sanitize_text_field', array_filter($v, 'is_scalar')) : sanitize_textarea_field((string) $v);
            if ($inputs[$k]['type'] === 'date' && is_string($values[$k])) {
                $values[$k] = self::iso_date($values[$k], isset($dates[$k]) ? $dates[$k] : 'YYYY-MM-DD');
            }
        }

        global $wpdb;
        $row    = $wpdb->get_var($wpdb->prepare("SELECT fields_data FROM {$wpdb->prefix}zappoppop_submissions WHERE id = %d", $sid)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $stored = json_decode((string) $row, true);
        $stored = is_array($stored) ? $stored : array();
        $get    = function ($k) use ($stored) {
            return (isset($stored[$k]) && is_scalar($stored[$k])) ? (string) $stored[$k] : '';
        };

        $consent = $get('_consent_at') !== '' && $get('_consent_text') !== '';
        $lead    = array(
            'email'     => $email,
            'source'    => 'zappoppop',
            'source_id' => (string) $sid,
            'popup_uid' => isset($ctx['uid']) ? sanitize_text_field((string) $ctx['uid']) : '',
            'fields'    => $values,
            'post_id'   => absint($get('_post_id')),
            'consent'   => $consent,
            'confirmed' => (bool) $confirmed,
        );
        if ($consent) {
            $lead['consent_text'] = sanitize_text_field($get('_consent_text'));
        }
        foreach (array('utm_source', 'utm_medium', 'utm_campaign', 'device') as $k) {
            if ($get('_' . $k) !== '') {
                $lead[$k] = sanitize_text_field($get('_' . $k));
            }
        }
        return $lead;
    }

    /* ------------------------------------------------------------------ Dates */

    /** Display format of each date input, keyed like popup_fields(). */
    protected static function date_formats($node, array &$out = array()) {
        if (!is_array($node)) {
            return $out;
        }
        if (isset($node['type']) && is_string($node['type']) && strtolower(trim($node['type'])) === 'date') {
            $name = !empty($node['fieldName']) ? $node['fieldName'] : (!empty($node['token']) ? $node['token'] : 'date');
            $key  = sanitize_key((string) $name);
            if (!isset($out[$key])) {
                $out[$key] = (isset($node['dateFormat']) && is_string($node['dateFormat'])) ? $node['dateFormat'] : 'YYYY-MM-DD';
            }
        }
        foreach ($node as $child) {
            self::date_formats($child, $out);
        }
        return $out;
    }

    /** YYYY-MM-DD from the popup's display format. Anything that is not a real date is returned unchanged. */
    protected static function iso_date($value, $format) {
        $v = trim($value);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $v, $m)) {
            list(, $y, $mo, $d) = $m;
        } elseif (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $v, $m) && ($format === 'MM/DD/YYYY' || $format === 'DD/MM/YYYY')) {
            $y  = $m[3];
            $mo = $format === 'MM/DD/YYYY' ? $m[1] : $m[2];
            $d  = $format === 'MM/DD/YYYY' ? $m[2] : $m[1];
        } else {
            return $value;
        }
        return checkdate((int) $mo, (int) $d, (int) $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : $value;
    }

    /* ------------------------------------------------------------------ Match fields */

    /** @return array{0:string,1:array} title and register_form payload of a saved popup. */
    protected static function form($uid, $title, array $config) {
        $s = self::settings($config);
        return array(
            'source'    => 'zappoppop',
            'popup_uid' => $uid,
            'title'     => sanitize_text_field($title),
            'list_ids'  => $s['lists'],
            'fields'    => array_values(self::popup_fields($config)),
        );
    }

    protected static function register_form(array $form) {
        return (string) apply_filters('autopotamus_register_form', '', $form);
    }

    public static function match() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to do this.', 'zappoppop'), '', array('response' => 403));
        }
        check_admin_referer('zappoppop_autopotamus_match');
        $uid = isset($_GET['uid']) ? sanitize_text_field(wp_unslash($_GET['uid'])) : '';
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT title, data FROM {$wpdb->prefix}zappoppop_items WHERE uid = %s", $uid), ARRAY_A); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        if (!self::runs() || !$row) {
            wp_die(esc_html__('Save the popup first, then press Match fields again.', 'zappoppop'), '', array('back_link' => true));
        }
        $config = json_decode((string) $row['data'], true);
        $form   = self::form($uid, (string) $row['title'], is_array($config) ? $config : array());
        $url    = self::register_form($form);
        if ($url === '') {
            wp_die(esc_html__('Autopotamus is not active.', 'zappoppop'), '', array('back_link' => true));
        }
        self::remember($uid, $form);
        wp_safe_redirect($url);
        exit;
    }

    protected static function remember($uid, array $form) {
        $all = get_option(self::FORMS_OPT, array());
        $all = is_array($all) ? $all : array();
        $all[$uid] = md5((string) wp_json_encode(array($form['list_ids'], $form['fields'])));
        update_option(self::FORMS_OPT, array_slice($all, -500, null, true), false);
    }

    /** Registers a popup on every save while sending is on; a matched popup is also kept up to date when sending is off. */
    public static function popup_saved($uid, $title, $data) {
        if (!self::runs() || !current_user_can('manage_options')) {
            return;
        }
        $all = get_option(self::FORMS_OPT, array());
        $all    = is_array($all) ? $all : array();
        $config = json_decode((string) $data, true);
        $config = is_array($config) ? $config : array();
        $on     = self::settings($config)['enable'];
        if (!$on && !isset($all[$uid])) {
            return;
        }
        $form    = self::form($uid, (string) $title, $config);
        $changed = !isset($all[$uid]) || md5((string) wp_json_encode(array($form['list_ids'], $form['fields']))) !== $all[$uid];
        if (($on || $changed) && self::register_form($form) !== '') {
            self::remember($uid, $form);
        }
    }

    /** Lists and the Match fields address for the builder accordion. */
    public static function admin_data() {
        $handle = 'zappoppop-ext-' . self::MODULE . '-admin';
        if (!wp_script_is($handle, 'enqueued')) {
            return;
        }
        $lists = self::options();
        wp_localize_script($handle, 'zappoppopAutopotamus', array(
            'active'   => $lists !== null,
            'lists'    => $lists === null ? array() : $lists,
            'matchUrl' => current_user_can('manage_options')
                ? add_query_arg(array('action' => 'zappoppop_autopotamus_match', '_wpnonce' => wp_create_nonce('zappoppop_autopotamus_match')), admin_url('admin-post.php'))
                : '',
            'types'    => array_keys(self::TYPES),
            'i18n'     => array(
                'noLists' => __('Autopotamus has no mail lists yet.', 'zappoppop'),
                'none'    => __('None', 'zappoppop'),
                'save'    => __('Save the popup first, then press Match fields.', 'zappoppop'),
            ),
        ));
    }
}
