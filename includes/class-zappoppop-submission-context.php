<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Context records saved with each sign-up (page, campaign, device, consent) inside fields_data.
 * They are technical keys, not form fields: strip() removes them wherever form fields are listed or passed on.
 * Delete and Anonymize cover them because both act on the whole row / fields_data.
 */
class ZapPopPop_Submission_Context {

    const KEYS = array('_post_id', '_page_url', '_utm_source', '_utm_medium', '_utm_campaign', '_device', '_consent_text', '_consent_at');

    const CONSENT_MAX = 300;

    public static function strip($fields) {
        return is_array($fields) ? array_diff_key($fields, array_flip(self::KEYS)) : array();
    }

    /**
     * @param mixed $page   Page data sent by the browser (untrusted).
     * @param array $fields Cleaned form fields of this sign-up.
     * @param array $config Popup configuration.
     */
    public static function collect($page, array $fields, array $config) {
        $page = is_array($page) ? $page : array();
        $get  = function ($k) use ($page) {
            return (isset($page[$k]) && is_scalar($page[$k])) ? (string) $page[$k] : '';
        };
        $out = array(
            '_post_id'  => self::post_id($get('post_id')),
            '_page_url' => self::page_url($get('url')),
        );
        foreach (array('utm_source', 'utm_medium', 'utm_campaign') as $k) {
            $out['_' . $k] = substr(sanitize_text_field($get($k)), 0, 100);
        }
        $out['_device'] = self::device($get('device'));
        return array_merge($out, self::consent($fields, $config));
    }

    /** A published, publicly viewable post or page, else 0. */
    public static function post_id($id) {
        $id = absint($id);
        if (!$id || get_post_status($id) !== 'publish') {
            return 0;
        }
        return is_post_type_viewable((string) get_post_type($id)) ? $id : 0;
    }

    /** Address on this site without query string or fragment, else ''. */
    public static function page_url($url) {
        $p    = wp_parse_url((string) $url);
        $home = wp_parse_url(home_url());
        if (!is_array($p) || !is_array($home) || empty($p['host']) || empty($p['scheme'])
            || !in_array(strtolower($p['scheme']), array('http', 'https'), true)
            || strtolower($p['host']) !== strtolower(isset($home['host']) ? $home['host'] : '')
            || (isset($p['port']) ? (int) $p['port'] : 0) !== (isset($home['port']) ? (int) $home['port'] : 0)) {
            return '';
        }
        $clean = strtolower($p['scheme']) . '://' . $p['host'] . (isset($p['port']) ? ':' . (int) $p['port'] : '') . (isset($p['path']) ? $p['path'] : '/');
        return substr(esc_url_raw($clean), 0, 500);
    }

    public static function device($value) {
        if ($value === 'mobile' || $value === 'desktop') {
            return $value;
        }
        return wp_is_mobile() ? 'mobile' : 'desktop';
    }

    /**
     * The exact wording of the consent box, read from the saved popup (never from the browser), when it was ticked.
     * Which field is the consent box comes from the `zappoppop_consent_field` filter.
     */
    protected static function consent(array $fields, array $config) {
        $none = array('_consent_text' => '', '_consent_at' => '');
        $key  = sanitize_key((string) apply_filters('zappoppop_consent_field', '', $config));
        if ($key === '' || empty($fields[$key])) {
            return $none;
        }
        $text = '';
        foreach (array('canvases', 'screens', 'elements') as $root) {
            if (!empty($config[$root])) {
                $text = self::wording($config[$root], $key);
                break;
            }
        }
        if ($text === '') {
            return $none;
        }
        return array('_consent_text' => $text, '_consent_at' => gmdate('Y-m-d H:i:s'));
    }

    /** Label of a single-option checkbox element, as the front end prints it. */
    protected static function wording($node, $key) {
        if (!is_array($node)) {
            return '';
        }
        $type = isset($node['type']) && is_string($node['type']) ? strtolower(trim($node['type'])) : '';
        if ($type === 'checkbox' || $type === 'checkboxes') {
            $name = !empty($node['fieldName']) ? $node['fieldName'] : (!empty($node['token']) ? $node['token'] : $type);
            if (sanitize_key((string) $name) === $key) {
                $raw   = isset($node['optionsList']) ? (string) $node['optionsList'] : (isset($node['checkboxLabel']) ? (string) $node['checkboxLabel'] : '');
                $items = array_values(array_filter(array_map('trim', preg_split('/[\r\n]+/', $raw)), 'strlen'));
                if (count($items) > 1) {
                    return '';
                }
                $text = $items ? $items[0] : __('I agree to the Terms & Privacy Policy', 'zappoppop');
                return function_exists('mb_substr') ? mb_substr($text, 0, self::CONSENT_MAX) : substr($text, 0, self::CONSENT_MAX);
            }
        }
        foreach ($node as $child) {
            $found = self::wording($child, $key);
            if ($found !== '') {
                return $found;
            }
        }
        return '';
    }
}
