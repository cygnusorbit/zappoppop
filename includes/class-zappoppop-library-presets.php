<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Premade library templates: one JSON file per template in /library-presets/.
 * Accepts a raw popup export, or {"template": {...meta}, "data": {...export}}.
 */
class ZapPopPop_Library_Presets {
    const MAX_FILES = 300;
    const MAX_BYTES = 1572864;

    public static function dir() {
        return ZAPPOPPOP_PATH . 'library-presets/';
    }

    /** Corner badge for a card: defaults/library-badges.json, then template.json "badge" override. Colours empty = theme colours. */
    public static function badge($tier, $meta = array()) {
        static $file = null;
        if ($file === null) {
            $file = array();
            $bp   = ZAPPOPPOP_PATH . 'defaults/library-badges.json';
            if (is_readable($bp) && filesize($bp) < 65536) {
                /* phpcs:ignore WordPress.WP.AlternativeFunctions -- reads a local plugin file, not a remote URL */ $bj = json_decode((string) file_get_contents($bp), true);
                if (is_array($bj)) { $file = $bj; }
            }
            $file = apply_filters('zappoppop_library_badges', $file);
            if (!is_array($file)) { $file = array(); }
        }
        $key = ($tier === 'pro') ? 'pro' : 'core';
        $out = array('text' => strtoupper($key), 'bg' => '', 'color' => '', 'hide' => false);
        $src = array(isset($file[$key]) && is_array($file[$key]) ? $file[$key] : array());
        if (isset($meta['badge']) && (is_array($meta['badge']) || is_object($meta['badge']))) { $src[] = (array) $meta['badge']; }
        foreach ($src as $row) {
            if (isset($row['text'])) {
                $t = sanitize_text_field((string) $row['text']);
                $out['text'] = function_exists('mb_substr') ? mb_substr($t, 0, 12) : substr($t, 0, 12);
            }
            foreach (array('bg', 'color') as $k) {
                if (isset($row[$k])) { $h = sanitize_hex_color((string) $row[$k]); $out[$k] = $h ? $h : ''; }
            }
            if (isset($row['hide'])) { $out['hide'] = filter_var($row['hide'], FILTER_VALIDATE_BOOLEAN); }
        }
        if ($out['text'] === '') { $out['hide'] = true; }
        return $out;
    }

    /* ZPP_TITLE_CATEGORY: group (text before " - " in the title, lower case) => category slug. Filter: zappoppop_library_title_category_map */
    public static function title_category_map() {
        $g = array(
            'ecommerce'    => array('sales', 'ecommerce', 'black friday'),
            'lead-gen'     => array('high opt-in', 'webinar', 'saas'),
            'business'     => array('car dealer', 'online course', 'dental', 'hotel', 'insurance', 'law firm', 'pet store', 'restaurant', 'spa', 'travel', 'bakery', 'real estate', 'nonprofit'),
            'fashion'      => array('fashion', 'activewear', 'bridal', 'denim', 'sustainable fashion', 'luxury', 'jewellery', "kids' fashion", 'sneakers', 'streetwear'),
            'festive'      => array('christmas', 'chinese new year', 'halloween', 'new year', 'hari raya', "valentine's"),
            'gaming'       => array('retro arcade', 'esports', 'shooter', 'mobile game', 'horror', 'racing', 'rpg', 'space game', 'streamer', 'sandbox'),
            'sports'       => array('badminton', 'basketball', 'boxing', 'cycling', 'football', 'golf', 'youth sports', 'running', 'sports', 'swimming', 'fitness'),
            'scenes'       => array('scene', 'fantasy film'),
            'feedback'     => array('survey', 'feedback'),
        );
        $map = array();
        foreach ($g as $slug => $names) { foreach ($names as $n) { $map[$n] = $slug; } }
        $map = apply_filters('zappoppop_library_title_category_map', $map);
        return is_array($map) ? $map : array();
    }

    /** Category slug for a title such as "Sales - Flash Sale 40% Off", or '' when no group matches. */
    public static function category_for_title($title) {
        $title = (string) $title;
        if (!preg_match('/^(.+?)\s+[-\x{2013}\x{2014}]\s+/u', $title, $m)) { return ''; }
        $key = function_exists('mb_strtolower') ? mb_strtolower(trim($m[1]), 'UTF-8') : strtolower(trim($m[1]));
        $key = str_replace(array("\xE2\x80\x99", "\xE2\x80\x98"), "'", $key);
        $map = self::title_category_map();
        if (!isset($map[$key])) { return ''; }
        $slug = sanitize_key((string) $map[$key]);
        return $slug;
    }

    /** @return array id => template (same shape as saved user templates, plus 'preset' => true) */
    public static function all() {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $cache = array();
        $files     = array();
        $roots_map = array();
        $roots     = array(array('path' => self::dir(), 'url' => ZAPPOPPOP_URL . 'library-presets/', 'source' => 'core'));
        foreach (ZapPopPop_Pro_API::roots('preset') as $r) {
            $roots[] = array('path' => rtrim($r['path'], '/\\') . '/', 'url' => $r['url'], 'source' => 'pro');
        }
        /* core folder first: on a duplicate slug the core template wins */
        foreach ($roots as $r) {
            $part = glob($r['path'] . '*.json');
            $part = is_array($part) ? $part : array();
            /* folder-per-template: library-presets/<name>/template.json (+ images) */
            $sub = glob($r['path'] . '*/template.json');
            if (is_array($sub)) {
                $part = array_merge($part, $sub);
            }
            sort($part);
            foreach ($part as $pf) {
                $files[]        = $pf;
                $roots_map[$pf] = $r;
            }
        }
        if (!class_exists('ZapPopPop_Sanitizer')) {
            require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-sanitizer.php';
        }
        foreach (array_slice($files, 0, self::MAX_FILES) as $f) {
            if (!is_readable($f) || filesize($f) > self::MAX_BYTES) { continue; }
            $is_dir   = (basename($f) === 'template.json');
            $folder   = $is_dir ? basename(dirname($f)) : '';
            $root     = $roots_map[$f];
            $base_dir = $is_dir ? dirname($f) . '/' : $root['path'];
            $base_url = $root['url'] . ($is_dir ? rawurlencode($folder) . '/' : '');
            if ($is_dir && (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._+ -]*$/', $folder) || strpos($folder, '..') !== false || is_link(dirname($f)))) { continue; }
            /* phpcs:ignore WordPress.WP.AlternativeFunctions -- reads a local plugin or upload temp file, not a remote URL */ $j = json_decode((string) file_get_contents($f));
            if (!is_object($j)) { continue; }

            $meta = array();
            $data = $j;
            if (isset($j->template, $j->data) && is_object($j->template) && is_object($j->data)) {
                $meta = get_object_vars($j->template);
                $data = $j->data;
            }
            $data = ZapPopPop_Sanitizer::anim_payload($data);
            if ($is_dir) {
                if (!class_exists('ZapPopPop_Template_Bundle')) { require_once ZAPPOPPOP_PATH . 'includes/class-zappoppop-template-bundle.php'; }
                $data = ZapPopPop_Template_Bundle::resolve_folder_assets($data, $base_dir, $base_url);
            }
            $json = wp_json_encode($data);
            $d    = json_decode((string) $json, true);
            if (!is_array($d)) { continue; }

            $canv = array();
            if (isset($d['canvases']) && is_array($d['canvases'])) { $canv = $d['canvases']; }
            elseif (isset($d['screens']) && is_array($d['screens'])) { $canv = $d['screens']; }

            $counts = array();
            $thumb  = array();
            $first  = true;
            foreach ($canv as $list) {
                if (!is_array($list)) { continue; }
                foreach ($list as $el) {
                    if (!is_array($el)) { continue; }
                    $type = isset($el['type']) ? sanitize_key((string) $el['type']) : 'element';
                    if ($type === '') { $type = 'element'; }
                    $counts[$type] = isset($counts[$type]) ? $counts[$type] + 1 : 1;
                    if ($first && count($thumb) < 60) {
                        $thumb[] = array(
                            'type'   => $type,
                            'left'   => isset($el['left']) ? intval($el['left']) : 0,
                            'top'    => isset($el['top']) ? intval($el['top']) : 0,
                            'width'  => isset($el['width']) ? intval($el['width']) : 100,
                            'height' => isset($el['height']) ? intval($el['height']) : 40,
                        );
                    }
                }
                $first = false;
            }
            $cm = array();
            if (isset($d['canvasMeta'][1]) && is_array($d['canvasMeta'][1])) { $cm = $d['canvasMeta'][1]; }
            elseif (isset($d['canvasMeta']['1']) && is_array($d['canvasMeta']['1'])) { $cm = $d['canvasMeta']['1']; }

            $slug = sanitize_key(str_replace(array('+', ' '), '-', $is_dir ? $folder : basename($f, '.json')));
            if ($slug === '') { continue; }

            $title = isset($meta['title']) ? sanitize_text_field((string) $meta['title']) : '';
            if ($title === '' && isset($d['title'])) { $title = sanitize_text_field((string) $d['title']); }
            if ($title === '') { $title = ucwords(str_replace(array('-', '_'), ' ', $slug)); }

            $img = isset($meta['image']) ? trim((string) $meta['image']) : '';
            if ($img !== '' && strpos($img, '..') === false && !preg_match('#^https?://#i', $img)) {
                $img = $base_url . ltrim($img, '/');
            }
            $img = ($img !== '' && strpos($img, '..') === false) ? esc_url_raw($img) : '';

            $cat = isset($meta['category']) ? sanitize_key((string) $meta['category']) : '';
            if ($cat === '' || $cat === 'custom' || $cat === 'premade') { /* ZPP_TITLE_CATEGORY_USE */
                $zappoppop_tc = self::category_for_title($title);
                if ($zappoppop_tc !== '') { $cat = $zappoppop_tc; }
            }
            /* template.json "template": {"hide_download": true} (or {"download": false}) hides the Download button */
            $no_dl = false;
            if (isset($meta['hide_download'])) { $no_dl = filter_var($meta['hide_download'], FILTER_VALIDATE_BOOLEAN); }
            elseif (isset($meta['download'])) { $no_dl = !filter_var($meta['download'], FILTER_VALIDATE_BOOLEAN); }
            /* ZPP_NEW_ADDED: optional template.json "added" (YYYY-MM-DD or unix time) drives the Library "New" badge */
            $added = 0;
            if (isset($meta['added']) && (is_string($meta['added']) || is_int($meta['added']))) {
                $added = is_numeric($meta['added']) ? (int) $meta['added'] : (int) strtotime(sanitize_text_field((string) $meta['added']) . ' 00:00:00 UTC');
                if ($added < 0) { $added = 0; }
            }
            $id  = 'preset-' . $slug;
            if (isset($cache[$id])) { continue; }
            $cache[$id] = array(
                'id'          => $id,
                'title'       => $title,
                'description' => isset($meta['description']) ? sanitize_textarea_field((string) $meta['description']) : '',
                'image'       => $img,
                'category'    => $cat !== '' ? $cat : 'premade',
                'counts'      => $counts,
                'total'       => array_sum($counts),
                'width'       => isset($cm['width']) ? max(100, intval($cm['width'])) : 640,
                'height'      => isset($cm['height']) ? max(100, intval($cm['height'])) : 400,
                'elements'    => $thumb,
                'data'        => (string) $json,
                'preset'      => true,
                'added'       => $added, /* ZPP_NEW_ADDED_KEY */
                'no_download' => $no_dl,
                'tier'        => ($root['source'] === 'pro' || (isset($meta['tier']) && $meta['tier'] === 'pro')) ? 'pro' : 'free',
                'source'      => $root['source'],
                'badge'       => self::badge(($root['source'] === 'pro' || (isset($meta['tier']) && $meta['tier'] === 'pro')) ? 'pro' : 'free', $meta),
            );
        }
        /* ZAPPOPPOP_PRESET_HIDE: templates the admin deleted are hidden (plugin files are never removed) */
        foreach (self::hidden() as $zappoppop_hid) { unset($cache[$zappoppop_hid]); }
        return $cache;
    }

    const HIDDEN_OPT = 'zappoppop_hidden_presets';

    /** @return string[] ids of bundled templates the admin deleted */
    public static function hidden() {
        $h = get_option(self::HIDDEN_OPT, array());
        if (!is_array($h)) { return array(); }
        $out = array();
        foreach ($h as $id) { $id = sanitize_key((string) $id); if ($id !== '' && strpos($id, 'preset-') === 0) { $out[] = $id; } }
        return array_values(array_unique($out));
    }

    public static function hide($id) {
        $id = sanitize_key((string) $id);
        if ($id === '' || strpos($id, 'preset-') !== 0) { return false; }
        $h = self::hidden(); $h[] = $id;
        return update_option(self::HIDDEN_OPT, array_values(array_unique($h)), false);
    }

    public static function restore_all() {
        return delete_option(self::HIDDEN_OPT);
    }
}
