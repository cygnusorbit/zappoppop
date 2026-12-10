<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * AI spec: a compact, structured popup description that an AI assistant can write.
 *
 * The spec is compiled server-side into full popup data, validated (bounds, text fit, overlap),
 * run through the same whitelist sanitizer as Save As Template / Import, and stored as an
 * INACTIVE draft. No HTML, CSS, SVG, scripts or external URLs are accepted: every value is a
 * number, an enumerated choice, a colour, plain text or an icon class.
 */
class ZapPopPop_Ai_Spec {
    const OPT_ACCESS = 'zappoppop_ai_access';
    const OPT_STATS  = 'zappoppop_ai_stats';
    const MAX_LAYERS = 60;
    const MAX_BYTES  = 200000;

    /* ZPP_AI_SETTINGS_JSON: neutral popup settings (same shape as a saved popup) */
    const SETTINGS_JSON = '{"box": {}, "close_on_backdrop": false, "animation": {"appearance": "slideInDown", "duration": 600, "delay": 0, "disappearance": "fadeOut"}, "sidetab": {"enable": false, "label": "", "pos": "left", "icon": "", "bg": "#c2185b", "radius": 6, "anim": "slide"}, "autoresponder": {"enable": false, "subject": "", "body": ""}, "overlay": {"opacity": 30, "color": "#000000", "enabled": true, "selected": "", "backgrounds": []}, "double_optin": {"enable": false, "recipient": "", "subject": "Please confirm your email address", "message": "", "from_email": "{{global-from-email}}", "from_name": "{{global-from-name}}", "thank_message": "", "thank_url": ""}, "notifications": [], "celebration": {"effect": "none"}, "popup_position": {"position": "center", "top": 50, "right": 50, "bottom": 50, "left": 50}, "targeting_triggers": {"enabled": true, "event": "", "mode": "every-time", "period_hours": 24, "start_delay": 0, "close_delay": 0, "scroll_offset": 600, "scroll_unit": "px", "idle_delay": 15, "activity": "always", "from": "", "to": "", "roles": ["all"], "area": "sitewide", "cats_all": true, "cats": [], "cats_archive": false, "tags_all": true, "tags": [], "tags_archive": false, "posts_all": true, "posts": [], "pages_all": true, "pages": [], "url_keywords": ""}, "mailchimp": [], "getresponse": [], "webhooks": {"url": "", "secret": ""}, "woocommerce": {"coupon": false, "amount": "", "days": ""}, "downloads": {"enable": false, "url": ""}}';

    public static function enabled() {
        return (int) get_option(self::OPT_ACCESS, 1) === 1;
    }

    public static function sanitize_access($v) {
        return in_array($v, array(1, '1', true, 'true', 'on'), true) ? 1 : 0;
    }

    public static function sanitize_stats($v) {
        $v = is_array($v) ? $v : array();
        return array('created' => isset($v['created']) ? max(0, (int) $v['created']) : 0, 'last' => isset($v['last']) ? max(0, (int) $v['last']) : 0);
    }

    public static function stats() {
        return self::sanitize_stats(get_option(self::OPT_STATS, array()));
    }

    public static function fonts() {
        return array(
            'sans'  => 'Montserrat, Arial, sans-serif',
            'serif' => 'Georgia, serif',
            'mono'  => 'ui-monospace, Menlo, Consolas, monospace',
        );
    }

    public static function layer_types() {
        return array('shape', 'label', 'icon', 'email', 'submit', 'button', 'close');
    }

    /* ------------------------------------------------------------ guide for the AI */
    public static function guide() {
        $g  = "# ZapPopPop popup spec (for AI assistants)\n\n";
        $g .= "Write ONE JSON object. It is compiled into a popup and saved as an inactive draft; the site owner reviews it in the builder.\n\n";
        $g .= "## Top level\n";
        $g .= "- title (string, required)\n- width, height (numbers 120-1200; common: 300x600, 336x280, 120x240, 600x400)\n";
        $g .= "- background: {color: '#hex', color2: '#hex' (optional gradient), angle: 0-360}\n- radius (0-60, corner radius)\n";
        $g .= "- layers: array, max " . self::MAX_LAYERS . ", drawn bottom to top\n";
        $g .= "- thank_you (optional): {title, text, accent: '#hex', ink: '#hex'}. Added automatically as screen 2 when a submit layer exists.\n\n";
        $g .= "## Layers (x, y = top-left in px inside the popup; w, h in px)\n";
        $g .= "- shape: x,y,w,h, fill '#hex', opacity 0-1, shape circle|pill|rectangle|rounded, radius, rotate (degrees)\n";
        $g .= "- label: text, x,y,w,h, size 8-120, weight 300-900, color, align left|center|right, opacity, line_height 0.8-3, letter_spacing, font sans|serif|mono\n";
        $g .= "- icon: icon (Font Awesome 4 class like 'fas fa-star'), x,y,size, color, opacity\n";
        $g .= "- email: x,y,w,h, placeholder, bg, color, border, radius (the field label is hidden automatically)\n";
        $g .= "- submit: x,y,w,h, text, bg, color, hover, radius, size\n";
        $g .= "- button: x,y,w,h, text, bg, color, radius, size, action close|link, url (https only)\n";
        $g .= "- close: x,y, color\n\n";
        $g .= "## Rules that keep the design clean\n";
        $g .= "1. Every layer must sit inside width x height.\n";
        $g .= "2. Text and form layers must never overlap each other; leave at least 8px between them.\n";
        $g .= "3. A label box must be tall enough for its text: lines x size x line_height <= h (about 0.56 x size px per character).\n";
        $g .= "4. Build the main graphic from shapes and icons (no photos, no external URLs, no HTML or CSS).\n";
        $g .= "5. One hero graphic, a short headline, one email field and one high-contrast button. Use contrast of at least 4.5:1 for text.\n";
        $g .= "6. Put a close layer in a corner (e.g. x = width - 36, y = 4).\n\n";
        $g .= "## Minimal example\n";
        $g .= wp_json_encode(self::example(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
        return $g;
    }

    public static function example() {
        return array(
            'title'      => 'Welcome 10% off',
            'width'      => 300,
            'height'     => 420,
            'background' => array('color' => '#111111', 'color2' => '#2a2a2a', 'angle' => 160),
            'radius'     => 16,
            'layers'     => array(
                array('type' => 'shape', 'name' => 'Glow', 'x' => 90, 'y' => 40, 'w' => 120, 'h' => 120, 'fill' => '#facc15', 'opacity' => 0.25, 'shape' => 'circle'),
                array('type' => 'icon', 'name' => 'Gift', 'icon' => 'fas fa-gift', 'x' => 120, 'y' => 70, 'size' => 60, 'color' => '#facc15'),
                array('type' => 'label', 'name' => 'Headline', 'text' => 'Get 10% off your first order', 'x' => 24, 'y' => 180, 'w' => 252, 'h' => 70, 'size' => 26, 'weight' => '900', 'color' => '#ffffff', 'align' => 'center'),
                array('type' => 'email', 'name' => 'Email', 'x' => 24, 'y' => 280, 'w' => 252, 'h' => 46, 'placeholder' => 'Your email', 'radius' => 10),
                array('type' => 'submit', 'name' => 'Submit', 'x' => 24, 'y' => 336, 'w' => 252, 'h' => 50, 'text' => 'Claim my 10%', 'bg' => '#facc15', 'color' => '#111111', 'radius' => 10),
                array('type' => 'close', 'x' => 264, 'y' => 4, 'color' => '#a1a1aa'),
            ),
        );
    }

    /* ------------------------------------------------------------ value readers */
    protected static function num($a, $k, $def, $min, $max, &$warn = null, $where = '') {
        if (!isset($a[$k]) || !is_numeric($a[$k])) { return $def; }
        $v = (float) $a[$k];
        if ($v < $min || $v > $max) {
            if (is_array($warn)) { $warn[] = sprintf('%s: %s=%s is outside %s..%s and was clamped.', $where, $k, $v, $min, $max); }
            $v = max($min, min($max, $v));
        }
        return round($v, 2);
    }

    protected static function col($a, $k, $def) {
        if (!isset($a[$k]) || !is_string($a[$k])) { return $def; }
        $v = trim($a[$k]);
        if (strtolower($v) === 'transparent') { return 'transparent'; }
        return preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $v) ? strtolower($v) : $def;
    }

    protected static function txt($a, $k, $def, $max = 300) {
        if (!isset($a[$k]) || !is_scalar($a[$k])) { return $def; }
        $v = sanitize_text_field((string) $a[$k]);
        $v = function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
        return $v === '' ? $def : $v;
    }

    protected static function pick($a, $k, array $allowed, $def) {
        $v = isset($a[$k]) && is_scalar($a[$k]) ? strtolower((string) $a[$k]) : '';
        return in_array($v, $allowed, true) ? $v : $def;
    }

    protected static function lum($hex) {
        $h = ltrim($hex, '#');
        if (strlen($h) === 3) { $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2]; }
        if (strlen($h) < 6) { return 0.5; }
        $c = array(hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2)));
        return (0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2]) / 255;
    }

    /* ------------------------------------------------------------ element factory */
    protected static function base($id, $type, $name, $x, $y, $w, $h, $z) {
        return array(
            'sizePresetApplied' => true, 'borderRadius' => 0, 'opacity' => 1, 'fontSize' => 14, 'fontWeight' => '400', 'lineHeight' => 1.4, 'letterSpacing' => 0,
            'textAlign' => 'left', 'padding' => 0, 'animation' => 'none', 'content' => '', 'goto_canvas' => 2, 'goto_screen' => 2, 'locked' => false, 'hidden' => false,
            'custom_settings' => new stdClass(), 'animDuration' => 1000, 'anim_duration' => 1000, 'logicEnabled' => false, 'logicAction' => 'show', 'logicMatch' => 'all', 'logicRules' => array(),
            'id' => $id, 'type' => $type, 'name' => $name, 'top' => $y, 'left' => $x, 'width' => $w, 'height' => $h, 'zIndex' => $z,
        );
    }

    protected static function build_layer($l, $n, $W, $H, &$warn) {
        $type = isset($l['type']) ? strtolower((string) $l['type']) : '';
        if (!in_array($type, self::layer_types(), true)) {
            $warn[] = sprintf('Layer %d: unknown type "%s" was skipped.', $n, self::msg_text($type)); /* ZAPPOPPOP_P47 */
            return null;
        }
        $fonts = self::fonts();
        $where = sprintf('Layer %d (%s)', $n, $type);
        $name  = self::txt($l, 'name', ucfirst($type), 60);
        $x = self::num($l, 'x', 0, -50, 3000, $warn, $where);
        $y = self::num($l, 'y', 0, -50, 3000, $warn, $where);
        $w = self::num($l, 'w', 100, 4, 3000, $warn, $where);
        $h = self::num($l, 'h', 40, 4, 3000, $warn, $where);
        $id = 'layer_ai_' . $n;
        $z  = 10 + $n;
        $ff = $fonts[self::pick($l, 'font', array_keys($fonts), 'sans')];
        $weights = array('300', '400', '500', '600', '700', '800', '900');

        switch ($type) {
            case 'shape':
                $fill = self::col($l, 'fill', '#cccccc');
                $e = self::base($id, 'shape', $name, $x, $y, $w, $h, $z);
                $e = array_merge($e, array('opacity' => self::num($l, 'opacity', 1, 0, 1, $warn, $where), 'shapePreset' => self::pick($l, 'shape', array('circle', 'pill', 'rectangle', 'rounded'), 'rounded'),
                    'shapeFill' => $fill, 'shapeRadius' => self::num($l, 'radius', 0, 0, 500, $warn, $where), 'shapeStroke' => $fill, 'shapeStrokeWidth' => 0, 'strokeWidth' => 0,
                    'shapeRotate' => self::num($l, 'rotate', 0, -360, 360, $warn, $where)));
                return $e;
            case 'label':
                $text  = self::txt($l, 'text', '', 300);
                $align = self::pick($l, 'align', array('left', 'center', 'right'), 'center');
                $e = self::base($id, 'label', $name, $x, $y, $w, $h, $z);
                return array_merge($e, array('opacity' => self::num($l, 'opacity', 1, 0, 1, $warn, $where), 'fontSize' => self::num($l, 'size', 16, 8, 120, $warn, $where),
                    'fontWeight' => self::pick($l, 'weight', $weights, '600'), 'lineHeight' => self::num($l, 'line_height', 1.3, 0.8, 3, $warn, $where),
                    'letterSpacing' => self::num($l, 'letter_spacing', 0, -5, 30, $warn, $where), 'textAlign' => $align, 'content' => $text, 'label' => $text, 'titleText' => $text,
                    'text' => $text, 'paragraphText' => $text, 'color' => self::col($l, 'color', '#ffffff'), 'fontFamily' => $ff, 'text_align' => $align, 'tag' => 'div'));
            case 'icon':
                $size = self::num($l, 'size', 32, 8, 300, $warn, $where);
                $cls  = isset($l['icon']) && is_string($l['icon']) && preg_match('/^fas? fa-[a-z0-9-]{2,40}$/', trim($l['icon'])) ? trim($l['icon']) : 'fas fa-star';
                $col  = self::col($l, 'color', '#ffffff');
                $e = self::base($id, 'icon', $name, $x, $y, $size, $size, $z);
                return array_merge($e, array('opacity' => self::num($l, 'opacity', 1, 0, 1, $warn, $where), 'textAlign' => 'center', 'content' => $cls, 'iconClass' => $cls,
                    'iconSize' => (int) round($size * 0.9), 'iconColor' => $col, 'color' => $col, 'bgColor' => 'transparent', 'transparentFill' => true));
            case 'email':
                $ph = self::txt($l, 'placeholder', 'Your email', 80);
                $e = self::base($id, 'email', $name, $x, $y, $w, $h, $z);
                return array_merge($e, array('placeholder' => $ph, 'content' => $ph, 'fontFamily' => $ff, 'fontSize' => self::num($l, 'size', 15, 8, 40, $warn, $where),
                    'color' => self::col($l, 'color', '#0f172a'), 'bgColor' => self::col($l, 'bg', '#ffffff'), 'borderColor' => self::col($l, 'border', '#ffffff'), 'borderWidth' => 1,
                    'borderRadius' => self::num($l, 'radius', 10, 0, 100, $warn, $where), 'filters' => array('trim'), 'validators' => array('email'), 'showFieldLabel' => false,
                    'label' => 'Email', 'fieldName' => 'email', 'fieldId' => 'email', 'token' => 'email', 'field_name' => 'email', 'required' => false, 'autocomplete' => 'email'));
            case 'submit':
                $t = self::txt($l, 'text', 'Submit', 60);
                $bg = self::col($l, 'bg', '#2563eb');
                $e = self::base($id, 'submit', 'Submit', $x, $y, $w, $h, $z);
                return array_merge($e, array('borderRadius' => self::num($l, 'radius', 10, 0, 100, $warn, $where), 'fontSize' => self::num($l, 'size', 16, 8, 40, $warn, $where),
                    'fontWeight' => '800', 'textAlign' => 'center', 'content' => $t, 'text' => $t, 'label' => $t, 'titleText' => $t, 'paragraphText' => $t, 'loadingText' => 'Sending...',
                    'fontFamily' => $ff, 'color' => self::col($l, 'color', '#ffffff'), 'bgColor' => $bg, 'bgCustom' => true, 'submitAction' => 'next_canvas', 'hoverColor' => self::col($l, 'hover', $bg)));
            case 'button':
                $t = self::txt($l, 'text', 'Learn more', 60);
                $act = self::pick($l, 'action', array('close', 'link'), 'close');
                $e = self::base($id, 'button', $name, $x, $y, $w, $h, $z);
                $e = array_merge($e, array('opacity' => self::num($l, 'opacity', 1, 0, 1, $warn, $where), 'borderRadius' => self::num($l, 'radius', 10, 0, 100, $warn, $where),
                    'fontSize' => self::num($l, 'size', 14, 8, 40, $warn, $where), 'fontWeight' => '700', 'textAlign' => 'center', 'content' => $t, 'text' => $t, 'label' => $t,
                    'fontFamily' => $ff, 'color' => self::col($l, 'color', '#ffffff'), 'bgColor' => self::col($l, 'bg', 'transparent'), 'buttonAction' => $act));
                if ($act === 'link') {
                    $url = isset($l['url']) && is_string($l['url']) ? esc_url_raw(trim($l['url']), array('https', 'http')) : '';
                    if ($url === '') { $warn[] = $where . ': a link button needs a valid http(s) url; it was changed to close.'; $e['buttonAction'] = 'close'; }
                    else { $e['buttonUrl'] = $url; $e['link'] = $url; $e['url'] = $url; }
                }
                return $e;
            case 'close':
                $e = self::base($id, 'close', 'Close', self::num($l, 'x', $W - 36, -50, 3000, $warn, $where), self::num($l, 'y', 4, -50, 3000, $warn, $where), 32, 32, $z);
                return array_merge($e, array('color' => self::col($l, 'color', '#ffffff'), 'bgColor' => 'transparent'));
        }
        return null;
    }

    protected static function canvas_meta($name, $W, $H, $bg, $radius, $anim) {
        $m = array('name' => $name, 'width' => $W, 'height' => $H, 'bg_mode' => 'solid', 'bg_color' => $bg['color'], 'grad_color1' => $bg['color'], 'grad_color2' => $bg['color'], 'grad_angle' => 135,
            'anim_appearance' => $anim, 'anim_duration' => 600, 'anim_delay' => 0, 'anim_disappearance' => 'fadeOut', 'logic_enabled' => false, 'close_btn_enabled' => false,
            'anim_exit_enabled' => false, 'canvas_radius' => $radius, 'autoclose' => 0, 'autoclose_delay' => 0);
        if (!empty($bg['color2'])) {
            $m['bg_mode'] = 'gradient'; $m['grad_color2'] = $bg['color2']; $m['grad_angle'] = $bg['angle'];
        }
        return $m;
    }

    /* ------------------------------------------------------------ quality checks */
    protected static function check_layout(array $els, $W, $H, &$warn, $screen) {
        $boxes = array();
        foreach ($els as $e) {
            $x = (float) $e['left']; $y = (float) $e['top']; $w = (float) $e['width']; $h = (float) $e['height'];
            if ($e['type'] !== 'close' && ($x < -1 || $y < -1 || $x + $w > $W + 1 || $y + $h > $H + 1)) {
                $warn[] = sprintf('%s: "%s" extends outside the %dx%d popup.', $screen, $e['name'], $W, $H);
            }
            if ($e['type'] === 'label' && $e['content'] !== '') {
                $size = (float) $e['fontSize']; $lh = (float) $e['lineHeight'];
                $chars = function_exists('mb_strlen') ? mb_strlen($e['content']) : strlen($e['content']);
                $lines = max(1, (int) ceil(($chars * $size * 0.56) / max(1, $w)));
                $need  = $lines * $size * $lh;
                if ($need > $h + 2) {
                    $warn[] = sprintf('%s: text "%s" needs about %dpx but its box is %dpx tall; make the box taller or the text smaller.', $screen, $e['name'], (int) ceil($need), (int) $h);
                    $h = $need;
                }
            }
            if (in_array($e['type'], array('label', 'email', 'submit', 'button'), true)) {
                $boxes[] = array($e['name'], $x, $y, $w, $h);
            }
        }
        $c = count($boxes);
        for ($i = 0; $i < $c; $i++) {
            for ($j = $i + 1; $j < $c; $j++) {
                $a = $boxes[$i]; $b = $boxes[$j];
                $ox = min($a[1] + $a[3], $b[1] + $b[3]) - max($a[1], $b[1]);
                $oy = min($a[2] + $a[4], $b[2] + $b[4]) - max($a[2], $b[2]);
                if ($ox > 1 && $oy > 1) {
                    $warn[] = sprintf('%s: "%s" overlaps "%s".', $screen, $a[0], $b[0]);
                }
            }
        }
    }

    /* ------------------------------------------------------------ compile */
    /**
     * @param mixed $spec JSON string or decoded array.
     * @return array {ok, errors[], warnings[], title, data(object|null)}
     */
    public static function compile($spec) {
        $out = array('ok' => false, 'errors' => array(), 'warnings' => array(), 'title' => '', 'data' => null);
        if (is_string($spec)) {
            if (strlen($spec) > self::MAX_BYTES) { $out['errors'][] = 'The spec is too large.'; return $out; }
            $spec = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', trim($spec)), true);
        }
        if (!is_array($spec) || (array_values($spec) === $spec && !empty($spec))) {
            $out['errors'][] = 'The spec must be one JSON object.';
            return $out;
        }
        $warn = array();
        $title = self::txt($spec, 'title', '', 80);
        if ($title === '') { $out['errors'][] = 'A title is required.'; return $out; }
        $W = (int) self::num($spec, 'width', 300, 120, 1200, $warn, 'Popup');
        $H = (int) self::num($spec, 'height', 400, 120, 1200, $warn, 'Popup');
        $bgIn = isset($spec['background']) && is_array($spec['background']) ? $spec['background'] : array();
        $bg = array('color' => self::col($bgIn, 'color', '#ffffff'), 'color2' => self::col($bgIn, 'color2', ''), 'angle' => (int) self::num($bgIn, 'angle', 160, 0, 360));
        $radius = (int) self::num($spec, 'radius', 12, 0, 60, $warn, 'Popup');
        $layers = isset($spec['layers']) && is_array($spec['layers']) ? array_values($spec['layers']) : array();
        if (!$layers) { $out['errors'][] = 'At least one layer is required.'; return $out; }
        if (count($layers) > self::MAX_LAYERS) {
            $warn[] = sprintf('Only the first %d layers were used.', self::MAX_LAYERS);
            $layers = array_slice($layers, 0, self::MAX_LAYERS);
        }

        $els = array(); $has_submit = false; $accent = '';
        foreach ($layers as $i => $l) {
            if (!is_array($l)) { $warn[] = sprintf('Layer %d is not an object and was skipped.', $i + 1); continue; }
            $e = self::build_layer($l, $i + 1, $W, $H, $warn);
            if ($e === null) { continue; }
            if ($e['type'] === 'submit') { $has_submit = true; if ($accent === '') { $accent = $e['bgColor']; } }
            $els[] = $e;
        }
        if (!$els) { $out['errors'][] = 'No valid layers were found.'; return $out; }
        self::check_layout($els, $W, $H, $warn, 'Screen 1');

        $cv   = array('1' => $els);
        $meta = array('1' => self::canvas_meta('Canvas 1', $W, $H, $bg, $radius, 'zoomIn'));
        if ($has_submit) {
            $ty = isset($spec['thank_you']) && is_array($spec['thank_you']) ? $spec['thank_you'] : array();
            $dark = self::lum($bg['color']) < 0.5;
            $ink  = self::col($ty, 'ink', $dark ? '#ffffff' : '#111111');
            $acc  = self::col($ty, 'accent', $accent !== '' && $accent !== 'transparent' ? $accent : '#22c55e');
            $cx   = (int) round($W / 2);
            $t2   = array();
            $fonts_all  = self::fonts();
            $sans_stack = $fonts_all['sans'];
            $mk = function ($type, $name, $x, $y, $w, $h, $extra) use (&$t2) {
                $n = count($t2) + 1;
                $t2[] = array_merge(self::base('layer_ai_ty_' . $n, $type, $name, $x, $y, $w, $h, 10 + $n), $extra);
            };
            $mk('shape', 'Badge', $cx - 40, (int) round($H * 0.28), 80, 80, array('shapePreset' => 'circle', 'shapeFill' => $acc, 'shapeStroke' => $acc, 'shapeStrokeWidth' => 0, 'strokeWidth' => 0, 'shapeRadius' => 0, 'shapeRotate' => 0));
            $mk('icon', 'Check', $cx - 20, (int) round($H * 0.28) + 20, 40, 40, array('textAlign' => 'center', 'content' => 'fas fa-check', 'iconClass' => 'fas fa-check', 'iconSize' => 36, 'iconColor' => self::lum($acc) < 0.5 ? '#ffffff' : '#111111', 'color' => '#ffffff', 'bgColor' => 'transparent', 'transparentFill' => true));
            $tt = self::txt($ty, 'title', "You're in!", 60);
            $tx = self::txt($ty, 'text', 'Thank you. Check your inbox.', 160);
            foreach (array(array('Thanks Title', $tt, 28, '900', (int) round($H * 0.28) + 100, 40), array('Thanks Text', $tx, 13, '500', (int) round($H * 0.28) + 148, 64)) as $row) {
                $mk('label', $row[0], 24, $row[4], $W - 48, $row[5], array('fontSize' => $row[2], 'fontWeight' => $row[3], 'lineHeight' => 1.3, 'textAlign' => 'center', 'content' => $row[1], 'label' => $row[1],
                    'titleText' => $row[1], 'text' => $row[1], 'paragraphText' => $row[1], 'color' => $ink, 'fontFamily' => $sans_stack, 'text_align' => 'center', 'tag' => 'div'));
            }
            $mk('close', 'Close', $W - 36, 4, 32, 32, array('color' => $ink, 'bgColor' => 'transparent'));
            $cv['2']   = $t2;
            $meta['2'] = self::canvas_meta('Thank You', $W, $H, $bg, $radius, 'fadeIn');
        }

        $settings = json_decode(self::SETTINGS_JSON, true);
        $settings['box'] = array('width' => $W, 'height' => $H);
        $data = array('title' => $title, 'canvases' => $cv, 'screens' => $cv, 'canvasMeta' => $meta, 'canvas_meta' => $meta, 'settings' => $settings);

        /* No external URLs, anywhere. */
        $json = wp_json_encode($data);
        if (preg_match_all('~https?://[^"\\\\\s]+~i', $json, $m)) {
            $home = wp_parse_url(home_url(), PHP_URL_HOST);
            foreach ($m[0] as $u) {
                $host = wp_parse_url($u, PHP_URL_HOST);
                if ($host && $host !== $home && strpos($u, 'schema') === false && !in_array($u, self::button_urls($els), true)) {
                    $out['errors'][] = 'External URLs are not allowed in a spec (' . esc_url_raw($u) . ').';
                    return $out;
                }
            }
        }

        $out['ok']       = true;
        $out['title']    = $title;
        $out['warnings'] = $warn;
        $out['data']     = json_decode($json);
        return $out;
    }

    protected static function button_urls(array $els) {
        $u = array();
        foreach ($els as $e) { if (!empty($e['url'])) { $u[] = $e['url']; } }
        return $u;
    }

    /* ------------------------------------------------------------ create draft */
    /**
     * Compile, sanitise with the shared whitelist, and store as an inactive draft.
     *
     * @return array {ok, errors[], warnings[], uid, edit_url}
     */
    /** ZAPPOPPOP_P47: text quoted from a pasted spec inside a message: plain text, short. */
    protected static function msg_text($v) {
        return is_scalar($v) ? mb_substr(sanitize_text_field((string) $v), 0, 40) : '?';
    }

    public static function create_draft($spec, $dry_run = false) {
        $c = self::compile($spec);
        $c['warnings'] = array_map('sanitize_text_field', array_map('strval', (array) $c['warnings']));
        $c['errors']   = array_map('sanitize_text_field', array_map('strval', (array) $c['errors']));
        if (!$c['ok']) { return array('ok' => false, 'errors' => $c['errors'], 'warnings' => $c['warnings'], 'uid' => '', 'edit_url' => ''); }
        if ($dry_run) { return array('ok' => true, 'errors' => array(), 'warnings' => $c['warnings'], 'uid' => '', 'edit_url' => ''); }
        global $wpdb;
        $obj  = ZapPopPop_Ajax_Templates::sanitize_object($c['data']);
        $json = wp_json_encode($obj);
        $base = sanitize_title($c['title']);
        $base = rtrim(substr($base === '' ? 'popup' : $base, 0, 29), '-');
        if ($base === '') { $base = 'popup'; }
        $uid = '';
        for ($i = 0; $i < 30; $i++) {
            $cand = $base . '-' . strtolower(wp_generate_password(6, false, false));
            if (!$wpdb->get_var($wpdb->prepare("SELECT COUNT(1) FROM {$wpdb->prefix}zappoppop_items WHERE uid = %s", $cand))) { $uid = $cand; break; } // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
        }
        if ($uid === '') { return array('ok' => false, 'errors' => array('Could not generate a unique id.'), 'warnings' => $c['warnings'], 'uid' => '', 'edit_url' => ''); }
        $ok = $wpdb->insert($wpdb->prefix . 'zappoppop_items', array('uid' => $uid, 'title' => $c['title'], 'data' => $json, 'status' => 'draft'), array('%s', '%s', '%s', '%s')); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
        if ($ok === false) { return array('ok' => false, 'errors' => array('Database error while creating the popup.'), 'warnings' => $c['warnings'], 'uid' => '', 'edit_url' => ''); }
        $st = self::stats();
        update_option(self::OPT_STATS, array('created' => $st['created'] + 1, 'last' => time()), false);
        do_action('zappoppop_ai_popup_created', $uid);
        return array('ok' => true, 'errors' => array(), 'warnings' => $c['warnings'], 'uid' => $uid, 'edit_url' => admin_url('admin.php?page=zappoppop-builder&uid=' . rawurlencode($uid)));
    }
}
