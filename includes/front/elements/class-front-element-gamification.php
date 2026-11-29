<?php
if (!defined('ABSPATH')) {
    exit;
}

class ZapPopPop_Front_Element_Gamification {

    public static function register() {
        ZapPopPop_Front_Element_Registry::register('rating', [__CLASS__, 'render_rating']);
        ZapPopPop_Front_Element_Registry::register('slider', [__CLASS__, 'render_slider']);
        ZapPopPop_Front_Element_Registry::register('signature', [__CLASS__, 'render_signature']);
        ZapPopPop_Front_Element_Registry::register('progress', [__CLASS__, 'render_progress']);
    }

    public static function render_rating(array $el, array $config = []) {
        $count = !empty($el['maxStars']) ? intval($el['maxStars']) : 5;
        $val = isset($el['ratingVal']) ? intval($el['ratingVal']) : (isset($el['content']) ? intval($el['content']) : 5);
        $color = !empty($el['ratingColor']) ? esc_attr($el['ratingColor']) : '#f59e0b';
        $field = !empty($el['field_name']) ? sanitize_key($el['field_name']) : 'rating';
        $size = !empty($el['fontSize']) ? intval($el['fontSize']) : 22;

        $html = sprintf(
            '<div class="zappoppop-front-rating" data-max="%1$d" data-val="%2$d" data-field="%3$s" style="display:flex;align-items:center;gap:4px;height:100%%;font-size:%4$dpx;color:%5$s;cursor:pointer;">',
            $count,
            $val,
            esc_attr($field),
            $size,
            $color
        );
        for ($i = 1; $i <= $count; $i++) {
            $star = ($i <= $val) ? '★' : '☆';
            $html .= '<span class="zappoppop-star-glyph" data-index="' . $i . '">' . $star . '</span>';
        }
        $html .= '<input type="hidden" name="' . esc_attr($field) . '" value="' . $val . '"></div>';
        return $html;
    }

    public static function render_slider(array $el, array $config = []) {
        $min = isset($el['min']) ? floatval($el['min']) : 0;
        $max = isset($el['max']) ? floatval($el['max']) : 100;
        $step = !empty($el['step']) ? floatval($el['step']) : 1;
        $val = isset($el['sliderVal']) ? floatval($el['sliderVal']) : (isset($el['content']) ? floatval($el['content']) : 50);
        $color = !empty($el['sliderColor']) ? esc_attr($el['sliderColor']) : '#3b82f6';
        $field = !empty($el['field_name']) ? sanitize_key($el['field_name']) : 'slider_val';

        return sprintf(
            '<div class="zappoppop-front-slider-wrap" style="width:100%%;height:100%%;display:flex;flex-direction:column;justify-content:center;padding:0 8px;box-sizing:border-box;"><input type="range" name="%1$s" min="%2$s" max="%3$s" step="%4$s" value="%5$s" class="zappoppop-front-slider" style="width:100%%;accent-color:%6$s;margin:0;"><div style="display:flex;justify-content:space-between;font-size:11px;color:#64748b;margin-top:4px;"><span>%2$s</span><span class="zappoppop-slider-pill" style="font-weight:700;color:%6$s;">%5$s</span><span>%3$s</span></div></div>',
            esc_attr($field),
            $min,
            $max,
            $step,
            $val,
            $color
        );
    }

    public static function render_signature(array $el, array $config = []) {
        $color = !empty($el['sigColor']) ? esc_attr($el['sigColor']) : '#0f172a';
        $label = !empty($el['clearLabel']) ? esc_html($el['clearLabel']) : esc_html__('Clear Signature', 'zappoppop');
        $field = !empty($el['field_name']) ? sanitize_key($el['field_name']) : 'digital_signature';

        return sprintf(
            '<div class="zappoppop-front-signature-wrap" data-color="%1$s" style="width:100%%;height:100%%;border:inherit;border-radius:inherit;background:inherit;position:relative;overflow:hidden;"><canvas class="zappoppop-sig-canvas" style="width:100%%;height:100%%;display:block;cursor:crosshair;"></canvas><button type="button" class="zappoppop-sig-clear-btn" style="position:absolute;bottom:6px;right:6px;background:#e2e8f0;color:#475569;border:none;border-radius:3px;padding:2px 8px;font-size:10px;cursor:pointer;">%2$s</button><input type="hidden" name="%3$s" value=""></div>',
            $color,
            $label,
            esc_attr($field)
        );
    }

    public static function render_progress(array $el, array $config = []) {
        $pct = isset($el['progressVal']) ? intval($el['progressVal']) : (isset($el['content']) ? intval($el['content']) : 60);
        $pct = max(0, min(100, $pct));
        $fill = !empty($el['progressColor']) ? esc_attr($el['progressColor']) : '#3b82f6';
        $track = !empty($el['bgColor']) ? esc_attr($el['bgColor']) : '#e2e8f0';

        return sprintf(
            '<div class="zappoppop-front-progress-wrap" style="width:100%%;height:100%%;border-radius:inherit;background:%1$s;overflow:hidden;position:relative;display:flex;align-items:center;"><div class="zappoppop-progress-fill" style="width:%2$d%%;height:100%%;background:%3$s;transition:width 0.3s ease;"></div><span style="position:absolute;width:100%%;text-align:center;font-size:10px;font-weight:700;color:inherit;user-select:none;">%2$d%%</span></div>',
            $track,
            $pct,
            $fill
        );
    }
}
