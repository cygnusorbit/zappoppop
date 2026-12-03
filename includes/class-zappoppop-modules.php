<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Module registry.
 *
 * Merges built-in manifests (modules/<slug>/module.json) with those of companion plugins
 * (registered through the zappoppop_module_roots filter) into one validated list.
 * ZAPPOPPOP_UPLOADER_REMOVED: nothing is ever read from the uploads folder.
 * Read-only: nothing here installs, deletes or renders a module.
 *
 * Manifest schema v1: slug (= folder name), name, version, author, description,
 * locked (built-in only), default_active, order, on_missing (skip|block),
 * requires[], data_keys[], min_version, deprecated, template (built-in only).
 *
 * States: installed | available | deleted.
 * Built-in default = installed, uploaded default = available. Locked = always installed.
 */
class ZapPopPop_Modules {

    const SCHEMA    = 1;
    const STATE_OPT = 'zappoppop_modules_state';
    const MAX_JSON  = 65536;
    const MAX_FIELDS = 40;
    const FIELD_TYPES = ['toggle', 'text', 'textarea', 'number', 'select', 'color', 'url'];
    const MAX_HTML   = 65536;
    const ADOPTABLE  = ['triggers', 'exit_intent_sensitivity', 'scroll_depth', 'animation', 'overlay', 'popup_position', 'notifications', 'double_optin', 'targeting_triggers', 'celebration', 'autoresponder', 'sidetab', 'webhooks', 'woocommerce', 'downloads', 'logic_math', 'payments', 'video', 'sms', 'targeting', 'quiz', 'frequency', 'custom_code', 'mailchimp', 'getresponse', 'security'];
    const ORPHAN_OPT = 'zappoppop_modules_orphans';

    protected static $cache = null;

    public static function core_dir() {
        return ZAPPOPPOP_PATH . 'modules';
    }

    public static function flush() {
        self::$cache = null;
    }

    public static function slug_valid($slug) {
        return is_string($slug) && preg_match('/^[a-z0-9][a-z0-9-]{1,63}$/', $slug) === 1;
    }

    protected static function text($raw, $key, $max) {
        if (!isset($raw[$key]) || !is_scalar($raw[$key])) {
            return '';
        }
        return mb_substr(trim(wp_strip_all_tags((string) $raw[$key])), 0, $max);
    }

    protected static function slug_list($raw, $key, $strict_slug) {
        $out = [];
        if (isset($raw[$key]) && is_array($raw[$key])) {
            foreach ($raw[$key] as $v) {
                if (!is_string($v)) {
                    continue;
                }
                $ok = $strict_slug ? self::slug_valid($v) : (preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $v) === 1);
                if ($ok && !in_array($v, $out, true)) {
                    $out[] = $v;
                }
            }
        }
        return $out;
    }

    /** Clean the declarative field list of a manifest. Invalid fields are dropped. */
    protected static function fields($raw) {
        $out  = [];
        $seen = [];
        if (!isset($raw['fields']) || !is_array($raw['fields'])) {
            return $out;
        }
        foreach ($raw['fields'] as $f) {
            if (count($out) >= self::MAX_FIELDS) {
                break;
            }
            if (!is_array($f)) {
                continue;
            }
            $key  = (isset($f['key']) && is_string($f['key'])) ? $f['key'] : '';
            $type = (isset($f['type']) && is_string($f['type'])) ? $f['type'] : '';
            if (preg_match('/^[a-z][a-z0-9_]{0,39}$/', $key) !== 1 || isset($seen[$key]) || !in_array($type, self::FIELD_TYPES, true)) {
                continue;
            }
            $label = self::text($f, 'label', 80);
            $n = [
                'key'        => $key,
                'type'       => $type,
                'label'      => ($label !== '' ? $label : $key),
                'help'       => self::text($f, 'help', 160),
                'default'    => (isset($f['default']) && is_scalar($f['default'])) ? $f['default'] : null,
                'options'    => [],
                'min'        => 0,
                'max'        => 1000000,
                'step'       => 1,
                'max_length' => ($type === 'textarea' || $type === 'url') ? 2000 : 255,
            ];
            if ($type === 'select') {
                $opts = (isset($f['options']) && is_array($f['options'])) ? $f['options'] : [];
                foreach ($opts as $ok => $ov) {
                    if (count($n['options']) >= 50) {
                        break;
                    }
                    $val = is_array($ov) ? (isset($ov['value']) ? $ov['value'] : null) : $ok;
                    $lab = is_array($ov) ? (isset($ov['label']) ? $ov['label'] : $val) : $ov;
                    if (!is_scalar($val) || !is_scalar($lab) || preg_match('/^[A-Za-z0-9_.:-]{1,64}$/', (string) $val) !== 1) {
                        continue;
                    }
                    $n['options'][(string) $val] = mb_substr(trim(wp_strip_all_tags((string) $lab)), 0, 80);
                }
                if (!$n['options']) {
                    continue;
                }
            }
            if ($type === 'number') {
                foreach (['min', 'max', 'step'] as $nk) {
                    if (isset($f[$nk]) && is_numeric($f[$nk])) {
                        $n[$nk] = $f[$nk] + 0;
                    }
                }
                if ($n['step'] <= 0) {
                    $n['step'] = 1;
                }
                if ($n['min'] > $n['max']) {
                    $n['max'] = $n['min'];
                }
            }
            if (isset($f['max_length']) && is_numeric($f['max_length']) && in_array($type, ['text', 'textarea'], true)) {
                $n['max_length'] = max(1, min(2000, (int) $f['max_length']));
            }
            $seen[$key] = true;
            $out[]      = $n;
        }
        return $out;
    }

    /** Validate and clean one manifest. Returns null when it is unusable. */
    public static function normalize($raw, $source, $folder) {
        if (!is_array($raw)) {
            return null;
        }
        $slug = isset($raw['slug']) && is_string($raw['slug']) ? $raw['slug'] : '';
        if (!self::slug_valid($slug) || $slug !== $folder) {
            return null;
        }
        $name = self::text($raw, 'name', 80);
        if ($name === '') {
            return null;
        }
        $version = self::text($raw, 'version', 20);
        if (preg_match('/^\d+(\.\d+){0,3}([-+][0-9A-Za-z.-]+)?$/', $version) !== 1) {
            $version = '1.0.0';
        }
        $min = self::text($raw, 'min_version', 20);
        if (preg_match('/^\d+(\.\d+){0,3}$/', $min) !== 1) {
            $min = '';
        }
        $core     = ($source === 'core');
        $on_miss  = (isset($raw['on_missing']) && $raw['on_missing'] === 'block') ? 'block' : 'skip';
        $template = '';
        if ($core && isset($raw['template']) && is_string($raw['template'])
            && preg_match('#^[A-Za-z0-9_/.-]+\.php$#', $raw['template']) === 1 && strpos($raw['template'], '..') === false) {
            $template = $raw['template'];
        }
        $order = isset($raw['order']) && is_numeric($raw['order']) ? max(0, min(9999, (int) $raw['order'])) : 1000;

        /* Declarative modules own exactly one namespaced settings key; they can never claim a built-in key. */
        $fields      = self::fields($raw);
        /* "accordion": "accordion.html" = static Inspector markup. Such a module may keep owning a few legacy settings keys. */
        $html        = (isset($raw['accordion']) && $raw['accordion'] === 'accordion.html'); /* ZAPPOPPOP_CORE_HTML: built-in modules may ship accordion.html too */
        $declarative = ($fields && $template === '' && !$html);
        $ext_key     = 'ext_' . str_replace('-', '_', $slug);
        $data_keys   = self::slug_list($raw, 'data_keys', false);
        $in_use      = self::slug_list($raw, 'in_use', false);
        if ($declarative) {
            $fkeys     = array_column($fields, 'key');
            $data_keys = [$ext_key];
            $in_use    = array_map(function ($k) use ($ext_key) {
                return $ext_key . '.' . $k;
            }, array_values(array_intersect($in_use, $fkeys)));
        } elseif ($html) {
            $allow     = apply_filters('zappoppop_module_adoptable_keys', self::ADOPTABLE);
            $allow     = is_array($allow) ? $allow : self::ADOPTABLE;
            $data_keys = array_values(array_intersect($data_keys, $allow));
            $in_use    = array_values(array_filter($in_use, function ($p) use ($data_keys) {
                $root = explode('.', $p);
                return in_array($root[0], $data_keys, true);
            }));
        } elseif (!$core) {
            $data_keys = [];
            $in_use    = [];
        }

        return [
            'schema'         => self::SCHEMA,
            'slug'           => $slug,
            'name'           => $name,
            'version'        => $version,
            'author'         => self::text($raw, 'author', 80),
            'description'    => self::text($raw, 'description', 240),
            'category'       => self::text($raw, 'category', 40),
            'image'          => self::image_url($raw),
            'buttons'        => self::actions($raw, 'buttons'),
            'links'          => self::actions($raw, 'links'),
            'locked'         => $core && !empty($raw['locked']),
            'allow_edit'     => self::flag($raw, 'allow_edit'),
            'allow_delete'   => self::flag($raw, 'allow_delete'),
            'allow_manage'   => self::flag($raw, 'allow_manage'),
            'allow_uninstall' => self::flag($raw, 'allow_uninstall'),
            'show_source_pill' => self::flag($raw, 'show_source_pill'),
            'show_state_pill' => self::flag($raw, 'show_state_pill'),
            'pills'          => self::pills($raw),
            'box'            => self::box($raw), /* ZAPPOPPOP_EXT_BOX */
            'badge'          => self::badge($raw), /* ZAPPOPPOP_EXT_BADGE */
            'default_active' => !empty($raw['default_active']),
            'order'          => $order,
            'on_missing'     => $on_miss,
            'requires'       => self::slug_list($raw, 'requires', true),
            'data_keys'      => $data_keys,
            'in_use'         => $in_use,
            'fields'         => $declarative ? $fields : [],
            'declarative'    => $declarative,
            'html'           => $html,
            'ext_key'        => $declarative ? $ext_key : '',
            'assets'         => ['css' => false, 'js' => false, 'admin_js' => false],
            'dir'            => '',
            'min_version'    => $min,
            'compatible'     => ($min === '' || !defined('ZAPPOPPOP_VERSION') || version_compare(ZAPPOPPOP_VERSION, $min, '>=')),
            'deprecated'     => !empty($raw['deprecated']),
            'hidden'         => (isset($raw['hidden']) && !in_array(is_string($raw['hidden']) ? strtolower(trim($raw['hidden'])) : $raw['hidden'], [false, 0, null, '', '0', 'false', 'no', 'off'], true)), /* ZAPPOPPOP_MODULE_HIDDEN */
            'template'       => $template,
            'source'         => $core ? 'core' : ($source === 'pro' ? 'pro' : 'uploaded'),
        ];
    }

    /** Optional module.json "image": any image URL or path (full URL, //host/path, /site/path or images/icon.png inside the module folder). */
    public static function image_url($raw) {
        $v = (is_array($raw) && isset($raw['image']) && is_string($raw['image'])) ? trim($raw['image']) : '';
        if ($v === '' || strlen($v) > 500 || preg_match('#[\s<>"\'\\\\\x00-\x1f]#', $v) === 1) {
            return '';
        }
        if (strpos($v, '//') === 0) {
            return preg_match('#^//[A-Za-z0-9.-]+(?::\d+)?(?:/\S*)?$#', $v) === 1 ? $v : '';
        }
        if (strpos($v, ':') !== false) {
            return (string) esc_url_raw($v, ['http', 'https']);
        }
        return preg_match('#(^|/)\.\.(/|$)#', preg_replace('#[?\#].*$#', '', $v)) === 1 ? '' : $v;
    }

    /** Validate a module.json link: http(s)/mailto/tel URL, //host/path, /site/path, admin page (page.php?x=1) or a file inside the module folder. */
    public static function link_url($v) {
        $v = is_string($v) ? trim($v) : '';
        if ($v === '' || strlen($v) > 500 || preg_match('#[\s<>"\'\\\\\x00-\x1f]#', $v) === 1) {
            return '';
        }
        if (preg_match('#^(?:https?|mailto|tel):#i', $v) === 1) {
            return (string) esc_url_raw($v, ['http', 'https', 'mailto', 'tel']);
        }
        if (strpos($v, '//') === 0) {
            return preg_match('#^//[A-Za-z0-9.-]+(?::\d+)?(?:/\S*)?$#', $v) === 1 ? $v : '';
        }
        if (strpos($v, ':') !== false) {
            return '';
        }
        return preg_match('#(^|/)\.\.(/|$)#', preg_replace('#[?\#].*$#', '', $v)) === 1 ? '' : $v;
    }

    /** Clean "buttons" / "links": [{label, url, icon (dashicon name), new_tab, primary}], max 6 each. */
    protected static function actions($raw, $key) {
        $out = [];
        if (!isset($raw[$key]) || !is_array($raw[$key])) {
            return $out;
        }
        foreach ($raw[$key] as $b) {
            if (count($out) >= 6) {
                break;
            }
            if (!is_array($b)) {
                continue;
            }
            $url   = self::link_url(isset($b['url']) ? $b['url'] : '');
            $label = self::text($b, 'label', 40);
            if ($url === '' || $label === '') {
                continue;
            }
            $icon = (isset($b['icon']) && is_string($b['icon'])) ? preg_replace('/^dashicons-/', '', $b['icon']) : '';
            $out[] = [
                'label'   => $label,
                'url'     => $url,
                'icon'    => preg_match('/^[a-z0-9-]{1,40}$/', $icon) === 1 ? $icon : '',
                'new_tab' => !empty($b['new_tab']),
                'primary' => !empty($b['primary']),
            ];
        }
        return $out;
    }

    /** Optional module.json "box" for the Extend card (ZAPPOPPOP_EXT_BOX): {"bg": "#fff1e2", "color": "#1d2327"}. Hex colours only; missing = default (PRO light orange, CORE light dark blue). */
    protected static function box($raw) {
        $out = ['bg' => '', 'color' => '', 'border' => ''];
        if (!is_array($raw) || !isset($raw['box']) || !is_array($raw['box'])) {
            return $out;
        }
        foreach (['bg', 'color', 'border'] as $k) {
            if (isset($raw['box'][$k]) && is_string($raw['box'][$k]) && preg_match('/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', trim($raw['box'][$k])) === 1) {
                $out[$k] = strtolower(trim($raw['box'][$k]));
            }
        }
        return $out;
    }

    /** Optional boolean manifest key, true unless explicitly false / 0 / "false" / "no" / "off". */
    protected static function flag($raw, $key) {
        if (!is_array($raw) || !array_key_exists($key, $raw)) {
            return true;
        }
        $v = $raw[$key];
        if (is_string($v)) {
            return !in_array(strtolower(trim($v)), ['false', '0', 'no', 'off', ''], true);
        }
        return !empty($v);
    }

    /**
     * Optional module.json "badge" for the thumbnail corner on the Extend page (ZAPPOPPOP_EXT_BADGE):
     * {"enabled": true, "text": "PRO", "bg": "#c1272d", "color": "#ffffff"}. Every key is optional; missing keys use the
     * defaults (PRO = primary colour, CORE = secondary colour). Text up to 12 chars, colours are #rgb / #rrggbb / #rrggbbaa only.
     */
    protected static function badge($raw) {
        $out = ['enabled' => null, 'text' => '', 'bg' => '', 'color' => ''];
        if (!is_array($raw) || !isset($raw['badge'])) {
            return $out;
        }
        $b = $raw['badge'];
        if (!is_array($b)) {
            $out['enabled'] = !in_array(is_string($b) ? strtolower(trim($b)) : $b, [false, 0, null, '', '0', 'false', 'no', 'off'], true);
            return $out;
        }
        if (array_key_exists('enabled', $b)) {
            $out['enabled'] = self::flag($b, 'enabled');
        }
        if (isset($b['text']) && is_scalar($b['text'])) {
            $out['text'] = mb_substr(trim(wp_strip_all_tags((string) $b['text'])), 0, 12);
        }
        foreach (['bg', 'color'] as $k) {
            if (isset($b[$k]) && is_string($b[$k]) && preg_match('/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', trim($b[$k])) === 1) {
                $out[$k] = strtolower(trim($b[$k]));
            }
        }
        return $out;
    }

    /** Custom pills: "pills": ["New", {"text": "Pro"}], max 4, text up to 24 chars. */
    protected static function pills($raw) {
        $out = [];
        if (!is_array($raw) || !isset($raw['pills']) || !is_array($raw['pills'])) {
            return $out;
        }
        foreach ($raw['pills'] as $p) {
            if (count($out) >= 4) {
                break;
            }
            $t = is_array($p) ? (isset($p['text']) ? $p['text'] : '') : $p;
            $t = is_scalar($t) ? mb_substr(trim(wp_strip_all_tags((string) $t)), 0, 24) : '';
            if ($t !== '') {
                $primary = is_array($p) && isset($p['style']) && $p['style'] === 'primary';
                $out[]   = ['text' => $t, 'style' => $primary ? 'primary' : 'secondary'];
            }
        }
        return $out;
    }

    protected static function inside($path, $root) {
        $p = realpath($path);
        $r = realpath($root);
        if ($p === false || $r === false) {
            return false;
        }
        return strpos($p . DIRECTORY_SEPARATOR, rtrim($r, '/\\') . DIRECTORY_SEPARATOR) === 0;
    }

    protected static function read_manifest($dir, $source) {
        $file = $dir . '/module.json';
        if (is_link($file) || !is_file($file) || !is_readable($file) || filesize($file) > self::MAX_JSON) {
            return null;
        }
        /* phpcs:ignore WordPress.WP.AlternativeFunctions -- reads a local plugin or upload temp file, not a remote URL */ $raw = json_decode((string) file_get_contents($file), true);
        $m   = self::normalize($raw, $source, basename($dir));
        if ($m) {
            $m['dir'] = $dir;
            foreach (['css' => 'module.css', 'js' => 'module.js', 'admin_js' => 'admin.js'] as $k => $name) {
                $f = $dir . '/' . $name;
                $m['assets'][$k] = (is_file($f) && !is_link($f) && is_readable($f) && self::inside($f, $dir));
            }
            if ($m['html']) {
                $f         = $dir . '/accordion.html';
                $m['html'] = (is_file($f) && !is_link($f) && is_readable($f) && self::inside($f, $dir) && filesize($f) <= self::MAX_HTML);
            }
        }
        return $m;
    }

    /** Public URL of a module folder (trailing slash). */
    public static function module_url($m) {
        if (!is_array($m) || empty($m['slug'])) {
            return '';
        }
        if ($m['source'] === 'pro') {
            return empty($m['base_url']) ? '' : $m['base_url'] . $m['slug'] . '/';
        }
        if ($m['source'] !== 'core') {
            return '';
        }
        return ZAPPOPPOP_URL . 'modules/' . $m['slug'] . '/';
    }

    /** True unless the module is known AND not installed (gate for backend/front features). */
    public static function active($slug) {
        return !self::get($slug) || self::is_installed($slug);
    }

    protected static function scan($root, $source, $url = '') {
        $out = [];
        if ($root === '' || !is_dir($root)) {
            return $out;
        }
        $dirs = glob(rtrim($root, '/\\') . '/*', GLOB_ONLYDIR);
        if (!is_array($dirs)) {
            return $out;
        }
        foreach ($dirs as $dir) {
            if (is_link($dir) || !self::inside($dir, $root)) {
                continue;
            }
            $m = self::read_manifest($dir, $source);
            if ($m) {
                $m['base_url'] = $url;
                $out[] = $m;
            }
        }
        return $out;
    }

    /** Every valid module, sorted by manifest order. A built-in slug cannot be shadowed by a companion plugin. */
    public static function all() {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $out = [];
        foreach (self::scan(self::core_dir(), 'core') as $m) {
            $out[$m['slug']] = $m;
        }
        foreach (ZapPopPop_Pro_API::roots('module') as $r) {
            foreach (self::scan($r['path'], 'pro', $r['url']) as $m) {
                if (!isset($out[$m['slug']])) {
                    $out[$m['slug']] = $m;
                }
            }
        }
        uasort($out, function ($a, $b) {
            return $a['order'] === $b['order'] ? strcmp($a['slug'], $b['slug']) : ($a['order'] < $b['order'] ? -1 : 1);
        });
        self::$cache = $out;
        return $out;
    }

    public static function get($slug) {
        $all = self::all();
        return (is_string($slug) && isset($all[$slug])) ? $all[$slug] : null;
    }

    /** Stored per-module state map (slug => installed|available|deleted). */
    public static function states() {
        $s = get_option(self::STATE_OPT, []);
        return is_array($s) ? $s : [];
    }

    public static function state($slug) {
        $m = self::get($slug);
        if (!$m) {
            return 'unknown';
        }
        if ($m['locked']) {
            return 'installed';
        }
        if (in_array($m['source'], ['uploaded', 'pro'], true) && !$m['compatible']) {
            return 'available';
        }
        $s = self::states();
        if (isset($s[$slug]) && in_array($s[$slug], ['installed', 'available', 'deleted'], true)) {
            return $s[$slug];
        }
        return $m['source'] === 'core' ? 'installed' : 'available';
    }

    /** Persist a module state (installed|available|deleted). Locked modules never change. */
    public static function set_state($slug, $state) {
        $m = self::get($slug);
        if (!$m || $m['locked'] || !in_array($state, ['installed', 'available', 'deleted'], true)) {
            return false;
        }
        $s = self::states();
        $s[$slug] = $state;
        update_option(self::STATE_OPT, $s, false);
        self::flush();
        return true;
    }

    public static function forget_state($slug) {
        $s = self::states();
        if (isset($s[$slug])) {
            unset($s[$slug]);
            update_option(self::STATE_OPT, $s, false);
        }
        self::flush();
    }

    /** Installed modules that list $slug in "requires" (slug => manifest). */
    public static function required_by($slug) {
        $out = [];
        foreach (self::installed() as $k => $m) {
            if ($k !== $slug && in_array($slug, $m['requires'], true)) {
                $out[$k] = $m;
            }
        }
        return $out;
    }

    public static function is_installed($slug) {
        return self::state($slug) === 'installed';
    }

    public static function installed() {
        $out = [];
        foreach (self::all() as $slug => $m) {
            if (self::is_installed($slug)) {
                $out[$slug] = $m;
            }
        }
        return $out;
    }

    /**
     * Translated display text of a module manifest field ('name' or 'description').
     * Built-in modules use literal strings (ZapPopPop_Module_Strings, so they reach the POT file);
     * add-on modules are translated through the 'zappoppop_module_text' filter by whoever ships them.
     */
    public static function display($m, $field) {
        $value = (is_array($m) && isset($m[$field])) ? (string) $m[$field] : '';
        if ($value === '' || empty($m['slug'])) {
            return $value;
        }
        if (isset($m['source']) && $m['source'] === 'core') {
            if (!class_exists('ZapPopPop_Module_Strings')) {
                require_once __DIR__ . '/class-zappoppop-module-strings.php';
            }
            $map = ZapPopPop_Module_Strings::map();
            return isset($map[$m['slug']][$field]) ? $map[$m['slug']][$field] : $value;
        }
        $out = apply_filters('zappoppop_module_text', $value, $field, $m['slug'], isset($m['source']) ? $m['source'] : '');
        return is_string($out) ? $out : $value;
    }

    /** slug => display name for installed modules (built-in names are translatable). */
    public static function labels() {
        $out = [];
        foreach (self::installed() as $slug => $m) {
            $out[$slug] = ZapPopPop_Modules::display($m, 'name');
        }
        return $out;
    }

    public static function locked() {
        $out = [];
        foreach (self::installed() as $slug => $m) {
            if ($m['locked']) {
                $out[] = $slug;
            }
        }
        return $out;
    }

    /** slug => 1|0 default switch for installed modules (locked = 1). */
    public static function defaults() {
        $out = [];
        foreach (self::installed() as $slug => $m) {
            $out[$slug] = 1; /* ZAPPOPPOP_MODULE_ADDON_ACTIVE: installed = active */
        }
        return $out;
    }

    /** What a popup does when it uses this module but it is not installed: skip | block. */
    public static function on_missing($slug) {
        $m = self::get($slug);
        return ($m && $m['on_missing'] === 'block') ? 'block' : 'skip';
    }

    /** An accordion.html module that owns settings keys must ship the admin.js that reads and writes them. */
    public static function ui_ok($m) {
        return !(!empty($m['html']) && !empty($m['data_keys']) && empty($m['assets']['admin_js']));
    }

    /**
     * data key => slug for settings keys owned ONLY by modules that are not installed.
     * $for_save also treats an installed module without its admin.js as absent, so a save can never wipe its data.
     */
    public static function missing_keys($for_save = false) {
        $kept = [];
        $out  = [];
        foreach (self::all() as $slug => $m) {
            if ($m['locked'] || (self::is_installed($slug) && (!$for_save || self::ui_ok($m)))) {
                foreach ($m['data_keys'] as $k) {
                    $kept[$k] = true;
                }
            }
        }
        foreach (self::all() as $slug => $m) {
            if ($m['locked'] || (self::is_installed($slug) && (!$for_save || self::ui_ok($m)))) {
                continue;
            }
            foreach ($m['data_keys'] as $k) {
                if (!isset($kept[$k]) && !isset($out[$k])) {
                    $out[$k] = $slug;
                }
            }
        }
        /* Keys of a deleted uploaded module stay protected (data kept, nothing rendered) until it is reinstalled or its data is removed. */
        $all = self::all();
        foreach (self::orphans() as $slug => $keys) {
            if (isset($all[$slug]) || !is_array($keys)) {
                continue;
            }
            foreach ($keys as $k) {
                if (is_string($k) && !isset($kept[$k]) && !isset($out[$k])) {
                    $out[$k] = $slug;
                }
            }
        }
        return $out;
    }

    public static function orphans() {
        $o = get_option(self::ORPHAN_OPT, []);
        return is_array($o) ? $o : [];
    }

    public static function set_orphan($slug, array $keys) {
        $o = self::orphans();
        if ($keys) {
            $o[$slug] = array_values($keys);
        } else {
            unset($o[$slug]);
        }
        update_option(self::ORPHAN_OPT, $o, false);
    }

    public static function clear_orphan($slug) {
        $o = self::orphans();
        if (isset($o[$slug])) {
            unset($o[$slug]);
            update_option(self::ORPHAN_OPT, $o, false);
        }
    }

    /**
     * Save-time guard. Settings owned by a not-installed module are never overwritten:
     * the previously stored value is restored, and a new value is dropped.
     * $settings is the decoded settings object; $prev_json the popup's stored JSON (or '').
     */
    public static function guard_save($settings, $prev_json) {
        $keys = self::missing_keys(true);
        if (!$keys || !is_object($settings)) {
            return $settings;
        }
        $prev = json_decode((string) $prev_json);
        $prev = (is_object($prev) && isset($prev->settings) && is_object($prev->settings)) ? $prev->settings : null;
        foreach (array_keys($keys) as $k) {
            if ($prev && property_exists($prev, $k)) {
                $settings->$k = $prev->$k;
            } else {
                unset($settings->$k);
            }
        }
        return $settings;
    }

    public static function path_value($arr, $path) {
        foreach (explode('.', $path) as $p) {
            if (!is_array($arr) || !array_key_exists($p, $arr)) {
                return null;
            }
            $arr = $arr[$p];
        }
        return $arr;
    }

    public static function truthy($v) {
        if (is_string($v)) {
            $v = trim($v);
            if (is_numeric($v)) {
                return (float) $v != 0;
            }
            return !in_array(strtolower($v), ['', 'false', 'off', 'no'], true);
        }
        return is_array($v) ? !empty($v) : (bool) $v;
    }

    /**
     * Render-time guard for a decoded popup config.
     * Returns ['config' => config without not-installed module data, 'blocked' => slugs].
     * A module blocks a popup only when its policy is "block" AND the popup really uses it (in_use).
     */
    public static function prepare_render(array $config) {
        $res = ['config' => $config, 'blocked' => []];
        $s   = (isset($config['settings']) && is_array($config['settings'])) ? $config['settings'] : [];
        foreach (self::all() as $slug => $m) {
            if ($m['locked'] || self::is_installed($slug) || $m['on_missing'] !== 'block') {
                continue;
            }
            foreach ($m['in_use'] as $path) {
                if (self::truthy(self::path_value($s, $path))) {
                    $res['blocked'][] = $slug;
                    break;
                }
            }
        }
        if (isset($res['config']['settings']) && is_array($res['config']['settings'])) {
            foreach (array_keys(self::missing_keys()) as $k) {
                unset($res['config']['settings'][$k]);
            }
        }
        $res['config'] = ZapPopPop_Module_Bridge::redact($res['config']); /* ZAPPOPPOP_REDACT */
        return $res;
    }

    /** Slugs of known modules that are not installed (used to keep their stored toggles). */
    public static function not_installed() {
        $out = [];
        foreach (self::all() as $slug => $m) {
            if (!$m['locked'] && !self::is_installed($slug)) {
                $out[] = $slug;
            }
        }
        return $out;
    }
}
