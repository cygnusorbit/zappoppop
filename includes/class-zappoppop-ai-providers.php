<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * AI provider registry and credentials. Core stores the choice (platform, model, key) but makes NO AI calls.
 * ZapPopPop Pro ("Generate with AI") or any add-on reads ZapPopPop_Ai_Providers::credentials() and makes the request.
 * Add a provider with the zappoppop_ai_providers filter.
 */
class ZapPopPop_Ai_Providers {
    const OPT_PLATFORM = 'zappoppop_ai_platform';
    const OPT_KEYS     = 'zappoppop_ai_keys';

    /** Request formats an add-on can implement. */
    public static function types() {
        return array('openai', 'anthropic', 'gemini', 'openai_compatible');
    }

    public static function all() {
        $p = array(
            'openai' => array(
                'label' => 'OpenAI', 'type' => 'openai', 'base' => 'https://api.openai.com/v1', 'docs' => 'https://platform.openai.com/api-keys',
                'pricing' => 'https://openai.com/api/pricing/', /* ZPP_AI_PRICES */
                'models' => array('gpt-6-luna' => 'GPT-6 Luna', 'gpt-6.1-terra' => 'GPT-6.1 Terra', 'gpt-6.2-sol' => 'GPT-6.2 Sol', 'gpt-5.4-mini' => 'GPT-5.4 mini'),
                'prices' => array('gpt-6-luna' => array(0.10, 0.50), 'gpt-6.1-terra' => array(1.00, 5.00), 'gpt-6.2-sol' => array(2.00, 10.00), 'gpt-5.4-mini' => array(0.75, 4.50)),
                'recommended' => 'gpt-6.1-terra',
                'notes' => array('gpt-6-luna' => __('Cheapest. Fine for simple popups; complex layouts may need a repair round.', 'zappoppop')),
            ),
            'gemini' => array(
                'label' => 'Google Gemini', 'type' => 'gemini', 'base' => 'https://generativelanguage.googleapis.com/v1beta', 'docs' => 'https://aistudio.google.com/app/apikey',
                'pricing' => 'https://ai.google.dev/gemini-api/docs/pricing',
                'models' => array('gemini-3.5-flash-lite' => 'Gemini 3.5 Flash-Lite', 'gemini-3.1-flash-lite' => 'Gemini 3.1 Flash-Lite', 'gemini-3.6-flash' => 'Gemini 3.6 Flash', 'gemini-3.8-flash' => 'Gemini 3.8 Flash', 'gemini-3.5-flash' => 'Gemini 3.5 Flash'),
                'prices' => array('gemini-3.5-flash-lite' => array(0.30, 2.50), 'gemini-3.1-flash-lite' => array(0.25, 1.50), 'gemini-3.6-flash' => array(0.75, 3.75), 'gemini-3.8-flash' => array(0.75, 3.75), 'gemini-3.5-flash' => array(1.50, 9.00)),
                'recommended' => 'gemini-3.5-flash-lite',
                'notes' => array(
                    'gemini-3.6-flash' => __('Introductory price until 31 Dec 2026, then $1.50 / $7.50.', 'zappoppop'),
                    'gemini-3.8-flash' => __('Introductory price until 31 Dec 2026, then $1.50 / $7.50.', 'zappoppop'),
                ),
            ),
            'anthropic' => array(
                'label' => 'Anthropic Claude', 'type' => 'anthropic', 'base' => 'https://api.anthropic.com/v1', 'docs' => 'https://console.anthropic.com/settings/keys',
                'pricing' => 'https://platform.claude.com/docs/en/about-claude/pricing',
                'models' => array('claude-haiku-5-5' => 'Claude Haiku 5.5', 'claude-sonnet-5-5' => 'Claude Sonnet 5.5', 'claude-opus-5-5' => 'Claude Opus 5.5'),
                'prices' => array('claude-haiku-5-5' => array(0.10, 0.50), 'claude-sonnet-5-5' => array(2.00, 10.00), 'claude-opus-5-5' => array(4.00, 20.00)),
                'recommended' => 'claude-sonnet-5-5',
            ),
            'custom' => array(
                'label' => __('Custom (OpenAI-compatible)', 'zappoppop'), 'type' => 'openai_compatible', 'base' => '', 'docs' => '', 'models' => array(), 'custom' => true,
            ),
        );
        $p = apply_filters('zappoppop_ai_providers', $p);
        $out = array();
        foreach ((array) $p as $slug => $row) {
            $slug = sanitize_key($slug);
            if ($slug === '' || !is_array($row) || empty($row['label']) || empty($row['type']) || !in_array($row['type'], self::types(), true)) { continue; }
            $models = array();
            if (!empty($row['models']) && is_array($row['models'])) {
                foreach ($row['models'] as $id => $label) {
                    if (is_string($id) && preg_match('/^[A-Za-z0-9._:\/-]{1,80}$/', $id)) { $models[$id] = sanitize_text_field((string) $label); }
                }
            }
            $prices = array(); $notes = array(); /* ZPP_AI_PRICES_SAN */
            if (!empty($row['prices']) && is_array($row['prices'])) {
                foreach ($row['prices'] as $pid => $pr) {
                    if (isset($models[$pid]) && is_array($pr) && isset($pr[0], $pr[1]) && is_numeric($pr[0]) && is_numeric($pr[1])) { $prices[$pid] = array(max(0.0, (float) $pr[0]), max(0.0, (float) $pr[1])); }
                }
            }
            if (!empty($row['notes']) && is_array($row['notes'])) {
                foreach ($row['notes'] as $pid => $note) {
                    if (isset($models[$pid]) && is_string($note)) { $notes[$pid] = sanitize_text_field($note); }
                }
            }
            $recommended = (!empty($row['recommended']) && is_string($row['recommended']) && isset($models[$row['recommended']])) ? $row['recommended'] : '';
            $out[$slug] = array(
                'label'  => sanitize_text_field((string) $row['label']),
                'type'   => $row['type'],
                'base'   => !empty($row['base']) ? esc_url_raw((string) $row['base'], array('https')) : '',
                'docs'   => !empty($row['docs']) ? esc_url_raw((string) $row['docs'], array('https')) : '',
                'models' => $models,
                'prices' => $prices,
                'notes'  => $notes,
                'recommended' => $recommended,
                'pricing' => !empty($row['pricing']) ? esc_url_raw((string) $row['pricing'], array('https')) : '',
                'custom' => !empty($row['custom']),
            );
        }
        return $out;
    }

    /* ------------------------------------------------------------ platform settings */
    public static function defaults() {
        return array('provider' => 'openai', 'model' => 'gpt-6.1-terra', 'base_url' => '', 'local' => 0, 'max_tokens' => 3000, 'hourly_limit' => 10);
    }

    public static function valid_model($provider, $model) {
        $all = self::all();
        if (!isset($all[$provider])) { return ''; }
        $model = is_string($model) ? trim($model) : '';
        if (!empty($all[$provider]['custom'])) {
            return preg_match('/^[A-Za-z0-9._:\/-]{1,80}$/', $model) ? $model : '';
        }
        if (isset($all[$provider]['models'][$model])) { return $model; }
        $first = array_keys($all[$provider]['models']);
        return $first ? (string) $first[0] : '';
    }

    /** Only https (or http to localhost for a local model); no credentials, query or fragment in the URL. */
    public static function valid_base_url($url, $local) {
        $url = is_string($url) ? trim($url) : '';
        if ($url === '') { return ''; }
        $parts = wp_parse_url($url);
        if (!is_array($parts) || empty($parts['host']) || !empty($parts['user']) || !empty($parts['pass']) || !empty($parts['query']) || !empty($parts['fragment'])) { return ''; }
        $scheme = isset($parts['scheme']) ? strtolower($parts['scheme']) : '';
        $host   = strtolower(trim($parts['host'], '[]'));
        $is_local_host = in_array($host, array('localhost', '127.0.0.1', '::1'), true);
        if ($local) {
            if (!($scheme === 'https' || ($scheme === 'http' && $is_local_host))) { return ''; }
        } else {
            if ($scheme !== 'https' || $is_local_host) { return ''; }
            if (filter_var($host, FILTER_VALIDATE_IP) && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) { return ''; }
        }
        $clean = $scheme . '://' . $parts['host'] . (isset($parts['port']) ? ':' . (int) $parts['port'] : '') . (isset($parts['path']) ? rtrim($parts['path'], '/') : '');
        return esc_url_raw($clean, array('https', 'http'));
    }

    public static function sanitize_settings($v) {
        $d   = self::defaults();
        $v   = is_array($v) ? $v : array();
        $all = self::all();
        $prov = isset($v['provider']) && is_string($v['provider']) && isset($all[sanitize_key($v['provider'])]) ? sanitize_key($v['provider']) : $d['provider'];
        if (!isset($all[$prov])) { $keys = array_keys($all); $prov = $keys ? $keys[0] : 'openai'; }
        $local = !empty($v['local']) && in_array($v['local'], array(1, '1', true, 'true', 'on'), true) ? 1 : 0;
        $model = self::valid_model($prov, isset($v['model']) ? $v['model'] : '');
        $base  = !empty($all[$prov]['custom']) ? self::valid_base_url(isset($v['base_url']) ? $v['base_url'] : '', $local) : '';
        $mt = isset($v['max_tokens']) && is_numeric($v['max_tokens']) ? (int) $v['max_tokens'] : $d['max_tokens'];
        $hl = isset($v['hourly_limit']) && is_numeric($v['hourly_limit']) ? (int) $v['hourly_limit'] : $d['hourly_limit'];
        return array('provider' => $prov, 'model' => $model, 'base_url' => $base, 'local' => $local, 'max_tokens' => max(256, min(8000, $mt)), 'hourly_limit' => max(1, min(120, $hl)));
    }

    public static function settings() {
        return self::sanitize_settings(get_option(self::OPT_PLATFORM, array()));
    }

    /* ------------------------------------------------------------ key storage (encrypted, never printed) */
    protected static function secret_key() {
        return hash('sha256', wp_salt('auth') . 'zappoppop_ai_keys', true);
    }

    public static function crypto_ok() {
        return function_exists('sodium_crypto_secretbox') && function_exists('random_bytes');
    }

    public static function sanitize_keys($v) {
        $v = is_array($v) ? $v : array();
        $out = array();
        foreach ($v as $slug => $cipher) {
            $slug = sanitize_key($slug);
            if ($slug !== '' && is_string($cipher) && preg_match('/^[A-Za-z0-9+\/=]{20,1200}$/', $cipher)) { $out[$slug] = $cipher; }
        }
        return $out;
    }

    public static function valid_key($key) {
        return is_string($key) && preg_match('/^[\x21-\x7E]{8,400}$/', $key) === 1;
    }

    public static function save_key($provider, $key) {
        $provider = sanitize_key($provider);
        if (!self::crypto_ok() || !isset(self::all()[$provider]) || !self::valid_key($key)) { return false; }
        $nonce  = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = sodium_crypto_secretbox($key, $nonce, self::secret_key());
        $all = self::sanitize_keys(get_option(self::OPT_KEYS, array()));
        $all[$provider] = base64_encode($nonce . $cipher); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- encoding of an encrypted blob for storage
        update_option(self::OPT_KEYS, $all, false);
        return true;
    }

    public static function clear_key($provider) {
        $provider = sanitize_key($provider);
        $all = self::sanitize_keys(get_option(self::OPT_KEYS, array()));
        unset($all[$provider]);
        update_option(self::OPT_KEYS, $all, false);
    }

    protected static function read_key($provider) {
        $provider = sanitize_key($provider);
        $all = self::sanitize_keys(get_option(self::OPT_KEYS, array()));
        if (!self::crypto_ok() || empty($all[$provider])) { return ''; }
        $raw = base64_decode($all[$provider], true); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- decoding of our own encrypted blob
        if (!is_string($raw) || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) { return ''; }
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), self::secret_key());
        return is_string($plain) ? $plain : '';
    }

    /** Non-secret key state for the admin screen. */
    public static function key_state($provider) {
        $k = self::read_key($provider);
        return array('has' => $k !== '', 'last4' => $k !== '' ? substr($k, -4) : '');
    }

    /**
     * Credentials for the active platform, for ZapPopPop Pro or an add-on that makes the request.
     * Needs manage_options. Returns WP_Error when nothing usable is configured.
     */
    public static function credentials() {
        if (!current_user_can('manage_options')) { return new WP_Error('zappoppop_ai_cap', __('Unauthorized action.', 'zappoppop')); }
        $s   = self::settings();
        $all = self::all();
        if (!isset($all[$s['provider']])) { return new WP_Error('zappoppop_ai_provider', __('Choose an AI platform first.', 'zappoppop')); }
        $p   = $all[$s['provider']];
        $key = self::read_key($s['provider']);
        $custom = !empty($p['custom']);
        if ($key === '' && !($custom && $s['local'])) { return new WP_Error('zappoppop_ai_key', __('Add an API key for the selected AI platform first.', 'zappoppop')); }
        if ($s['model'] === '') { return new WP_Error('zappoppop_ai_model', __('Choose a model first.', 'zappoppop')); }
        $base = $custom ? $s['base_url'] : $p['base'];
        if ($base === '') { return new WP_Error('zappoppop_ai_base', __('Enter the base URL of your OpenAI-compatible service.', 'zappoppop')); }
        return array('provider' => $s['provider'], 'type' => $p['type'], 'model' => $s['model'], 'base' => $base, 'local' => (int) $s['local'], 'max_tokens' => $s['max_tokens'], 'hourly_limit' => $s['hourly_limit'], 'key' => $key);
    }

    /** Option text for a model: name, "$in / $out" per 1M tokens, and the Recommended tag. */
    public static function option_label($provider, $model_id) { /* ZPP_AI_PRICES_LABEL */
        $label = isset($provider['models'][$model_id]) ? $provider['models'][$model_id] : (string) $model_id;
        if (isset($provider['prices'][$model_id])) {
            $label .= sprintf(' - $%s / $%s', number_format((float) $provider['prices'][$model_id][0], 2), number_format((float) $provider['prices'][$model_id][1], 2));
        }
        if (!empty($provider['recommended']) && $provider['recommended'] === $model_id) {
            $label .= ' (' . __('Recommended', 'zappoppop') . ')';
        }
        return $label;
    }

    /** Data for the admin script (no secrets). */
    public static function for_js() {
        $out = array();
        foreach (self::all() as $slug => $p) {
            $ks = self::key_state($slug);
            $out[$slug] = array('label' => $p['label'], 'models' => $p['models'], 'prices' => $p['prices'], 'notes' => $p['notes'], 'recommended' => $p['recommended'], 'pricing' => $p['pricing'], 'custom' => $p['custom'], 'docs' => $p['docs'], 'has_key' => $ks['has'], 'last4' => $ks['last4']);
        }
        return $out;
    }
}
