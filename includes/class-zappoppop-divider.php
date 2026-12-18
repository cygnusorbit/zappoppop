<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Divider element: style catalogue, defaults, input clamping and the visitor / Live Preview markup.
 *
 * Every value is structured data (enum, clamped number, colour or plain text); nothing a user types ends up in CSS
 * unchecked. The builder stage mirrors this markup in admin/js/builder/elements/divider-inspector.js, so Edit Mode,
 * Live Preview and the visitor always look the same.
 */
class ZapPopPop_Divider {

    const TYPE = 'divider';

    /** value => label of the Divider Type select (also the order of that select). */
    public static function styles() {
        return array(
            'solid'    => __('Solid Line', 'zappoppop'),
            'dashed'   => __('Dashed Line', 'zappoppop'),
            'dotted'   => __('Dotted Line', 'zappoppop'),
            'double'   => __('Double Line', 'zappoppop'),
            'groove'   => __('Groove Line', 'zappoppop'),
            'ridge'    => __('Ridge Line', 'zappoppop'),
            'fade'     => __('Fade Out (soft ends)', 'zappoppop'),
            'gradient' => __('Two-Color Gradient', 'zappoppop'),
            'dashdot'  => __('Dash and Dot', 'zappoppop'),
            'ornament' => __('Line with Center Ornament', 'zappoppop'),
            'text'     => __('Line with Center Text', 'zappoppop'),
        );
    }

    /** value => glyph of the center ornament. */
    public static function ornaments() {
        return array(
            'diamond' => "\u{25C6}",
            'star'    => "\u{2605}",
            'dot'     => "\u{25CF}",
            'heart'   => "\u{2665}",
            'flower'  => "\u{2740}",
            'spark'   => "\u{2726}",
        );
    }

    /** Built-in values of a new Divider (the builder factory defaults in defaults/layer-defaults.json repeat these). */
    public static function defaults() {
        return array(
            'dividerStyle'          => 'solid',
            'dividerColor'          => '#94a3b8',
            'dividerColor2'         => '#3b82f6',
            'dividerAccent'         => '#64748b',
            'dividerWeight'         => 2,
            'dividerOrientation'    => 'horizontal',
            'dividerWidthPct'       => 100,
            'dividerAlign'          => 'center',
            'dividerRound'          => false,
            'dividerGap'            => 12,
            'dividerOrnament'       => 'diamond',
            'dividerOrnamentSize'   => 16,
            'dividerText'           => 'OR',
            'dividerTextSize'       => 12,
        );
    }

    /** Whitelisted, clamped values; anything missing or invalid falls back to the default. */
    public static function props(array $el) {
        $d = self::defaults();

        $style = isset($el['dividerStyle']) && !is_array($el['dividerStyle']) ? (string) $el['dividerStyle'] : $d['dividerStyle'];
        if (!isset(self::styles()[$style])) {
            $style = $d['dividerStyle'];
        }
        $orn = isset($el['dividerOrnament']) && !is_array($el['dividerOrnament']) ? (string) $el['dividerOrnament'] : $d['dividerOrnament'];
        if (!isset(self::ornaments()[$orn])) {
            $orn = $d['dividerOrnament'];
        }
        $orient = (isset($el['dividerOrientation']) && $el['dividerOrientation'] === 'vertical') ? 'vertical' : 'horizontal';
        $align  = (isset($el['dividerAlign']) && in_array($el['dividerAlign'], array('left', 'center', 'right'), true)) ? $el['dividerAlign'] : 'center';

        $weight_raw = isset($el['dividerWeight']) ? $el['dividerWeight'] : (isset($el['dividerThickness']) ? $el['dividerThickness'] : $d['dividerWeight']);
        $weight     = self::num($weight_raw, 1, 30, $d['dividerWeight']);
        if (in_array($style, array('double', 'groove', 'ridge'), true) && $weight < 3) {
            $weight = 3; /* these browser border styles need at least 3px to show their second line / bevel */
        }

        $color  = self::color(isset($el['dividerColor']) ? $el['dividerColor'] : '', $d['dividerColor']);
        $color2 = self::color(isset($el['dividerColor2']) ? $el['dividerColor2'] : '', $d['dividerColor2']);
        $accent = self::color(isset($el['dividerAccent']) ? $el['dividerAccent'] : '', $d['dividerAccent']);

        $text = isset($el['dividerText']) && !is_array($el['dividerText']) ? sanitize_text_field((string) $el['dividerText']) : $d['dividerText'];
        $round = isset($el['dividerRound']) && !is_array($el['dividerRound']) && !empty($el['dividerRound']) && $el['dividerRound'] !== 'false' && $el['dividerRound'] !== '0';

        return array(
            'style'    => $style,
            'color'    => $color,
            'color2'   => $color2,
            'accent'   => $accent,
            'weight'   => $weight,
            'orient'   => $orient,
            'pct'      => self::num(isset($el['dividerWidthPct']) ? $el['dividerWidthPct'] : $d['dividerWidthPct'], 10, 100, $d['dividerWidthPct']),
            'align'    => $align,
            'round'    => $round,
            'gap'      => self::num(isset($el['dividerGap']) ? $el['dividerGap'] : $d['dividerGap'], 0, 60, $d['dividerGap']),
            'ornament' => $orn,
            'orn_size' => self::num(isset($el['dividerOrnamentSize']) ? $el['dividerOrnamentSize'] : $d['dividerOrnamentSize'], 8, 64, $d['dividerOrnamentSize']),
            'text'     => $text,
            'txt_size' => self::num(isset($el['dividerTextSize']) ? $el['dividerTextSize'] : $d['dividerTextSize'], 8, 48, $d['dividerTextSize']),
        );
    }

    /** Escaped inner HTML of a Divider layer (the layer wrapper and its position / opacity / animation come from the renderer). */
    public static function markup(array $el) {
        $p    = self::props($el);
        $vert = ($p['orient'] === 'vertical');
        $just = ($p['align'] === 'left') ? 'flex-start' : (($p['align'] === 'right') ? 'flex-end' : 'center');
        $len  = $vert ? 'height:' . $p['pct'] . '%;width:' . $p['weight'] . 'px;' : 'width:' . $p['pct'] . '%;height:' . $p['weight'] . 'px;';
        $dir  = $vert ? '180deg' : '90deg';
        $rad  = $p['round'] ? 'border-radius:999px;' : '';

        $outer = 'width:100%;height:100%;display:flex;box-sizing:border-box;'
            . ($vert ? 'flex-direction:column;align-items:center;justify-content:' . $just . ';' : 'align-items:center;justify-content:' . $just . ';');

        if (in_array($p['style'], array('ornament', 'text'), true)) {
            return self::decorated($p, $vert, $outer, $rad);
        }

        $line = $len . 'flex:0 0 auto;box-sizing:border-box;' . $rad;
        switch ($p['style']) {
            case 'fade':
                $line .= 'background:linear-gradient(' . $dir . ',transparent,' . $p['color'] . ' 50%,transparent);';
                break;
            case 'gradient':
                $line .= 'background:linear-gradient(' . $dir . ',' . $p['color'] . ',' . $p['color2'] . ');';
                break;
            case 'dashdot':
                $c = $p['color'];
                $line .= 'background-image:linear-gradient(' . $dir . ',' . $c . ' 0,' . $c . ' 10px,transparent 10px,transparent 15px,' . $c . ' 15px,' . $c . ' 19px,transparent 19px,transparent 24px);'
                    . 'background-repeat:' . ($vert ? 'repeat-y' : 'repeat-x') . ';background-size:' . ($vert ? '100% 24px' : '24px 100%') . ';';
                break;
            case 'solid':
                if ($p['round']) {
                    $line .= 'background-color:' . $p['color'] . ';';
                    break;
                }
                $line .= self::border_side($vert) . ':' . $p['weight'] . 'px solid ' . $p['color'] . ';' . 'width:' . ($vert ? '0' : $p['pct'] . '%') . ';height:' . ($vert ? $p['pct'] . '%' : '0') . ';';
                break;
            default: /* dashed, dotted, double, groove, ridge */
                $line .= self::border_side($vert) . ':' . $p['weight'] . 'px ' . $p['style'] . ' ' . $p['color'] . ';' . 'width:' . ($vert ? '0' : $p['pct'] . '%') . ';height:' . ($vert ? $p['pct'] . '%' : '0') . ';';
                break;
        }

        return '<div class="zappoppop-divider zappoppop-divider-' . esc_attr($p['style']) . '" style="' . esc_attr($outer) . '"><div class="zappoppop-divider-line" style="' . esc_attr($line) . '"></div></div>';
    }

    /** Line + center ornament / text + line. */
    protected static function decorated(array $p, $vert, $outer, $rad) {
        $len = $vert ? 'height:' . $p['pct'] . '%;' : 'width:' . $p['pct'] . '%;';
        $row = 'display:flex;align-items:center;gap:' . $p['gap'] . 'px;' . ($vert ? 'flex-direction:column;' : '') . $len . 'box-sizing:border-box;';
        $bar = 'flex:1 1 0;min-' . ($vert ? 'height' : 'width') . ':0;' . ($vert ? 'width:' : 'height:') . $p['weight'] . 'px;background-color:' . $p['color'] . ';' . $rad;

        if ($p['style'] === 'ornament') {
            $glyphs = self::ornaments();
            $mid = '<span class="zappoppop-divider-mark" style="' . esc_attr('flex:0 0 auto;line-height:1;font-size:' . $p['orn_size'] . 'px;color:' . $p['accent'] . ';') . '">' . esc_html($glyphs[$p['ornament']]) . '</span>';
        } else {
            $mid = '<span class="zappoppop-divider-mark" style="' . esc_attr('flex:0 0 auto;line-height:1.2;font-size:' . $p['txt_size'] . 'px;font-weight:600;letter-spacing:2px;white-space:nowrap;color:' . $p['accent'] . ';') . '">' . esc_html($p['text']) . '</span>';
        }

        return '<div class="zappoppop-divider zappoppop-divider-' . esc_attr($p['style']) . '" style="' . esc_attr($outer) . '"><div style="' . esc_attr($row) . '">'
            . '<span class="zappoppop-divider-line" style="' . esc_attr($bar) . '"></span>' . $mid . '<span class="zappoppop-divider-line" style="' . esc_attr($bar) . '"></span></div></div>';
    }

    protected static function border_side($vert) {
        return $vert ? 'border-left' : 'border-top';
    }

    protected static function num($v, $min, $max, $fallback) {
        if (is_array($v) || !is_numeric($v)) {
            return (int) $fallback;
        }
        return (int) max($min, min($max, round((float) $v)));
    }

    protected static function color($v, $fallback) {
        $c = (is_string($v) && class_exists('ZapPopPop_Sanitizer')) ? ZapPopPop_Sanitizer::css_color($v) : '';
        return $c !== '' ? $c : $fallback;
    }
}
