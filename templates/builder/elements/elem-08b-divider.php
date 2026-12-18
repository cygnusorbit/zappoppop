<?php
if (!defined('ABSPATH')) exit;
$zappoppop_div_lbl = 'display:block;font-size:10px;font-weight:700;color:#94a3b8;margin-bottom:4px;text-transform:uppercase;';
?>
<!-- DECOMPOSED MODULE 08b: DIVIDER (divider) -->
<div class="element-panel zappoppop-panel-specific" id="panel-elem-divider" data-elem-family="media" style="display:none;background:#0f172a;border:1px solid #1e293b;border-radius:8px;padding:12px;margin-bottom:14px;">
    <div style="font-size:10px;font-weight:800;color:#38bdf8;text-transform:uppercase;margin-bottom:10px;letter-spacing:0.5px;"><?php esc_html_e('Divider Settings', 'zappoppop'); ?></div>

    <div style="margin-bottom:10px;">
        <label for="prop-divider-style" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Divider Type', 'zappoppop'); ?></label>
        <div id="prop-divider-style-grid" style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:8px;"></div>
        <select id="prop-divider-style" class="widefat zappoppop-input zappoppop-gp-bind" data-prop="dividerStyle" style="font-size:12px;">
            <?php foreach (ZapPopPop_Divider::styles() as $zappoppop_div_val => $zappoppop_div_name) : ?>
                <option value="<?php echo esc_attr($zappoppop_div_val); ?>"><?php echo esc_html($zappoppop_div_name); ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px;">
        <div>
            <label for="prop-divider-orient" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Direction', 'zappoppop'); ?></label>
            <select id="prop-divider-orient" class="widefat zappoppop-input zappoppop-gp-bind" data-prop="dividerOrientation" style="font-size:12px;">
                <option value="horizontal"><?php esc_html_e('Horizontal', 'zappoppop'); ?></option>
                <option value="vertical"><?php esc_html_e('Vertical', 'zappoppop'); ?></option>
            </select>
        </div>
        <div>
            <label for="prop-divider-weight" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Thickness (px)', 'zappoppop'); ?></label>
            <input type="number" id="prop-divider-weight" class="widefat zappoppop-input zappoppop-gp-bind" data-prop="dividerWeight" min="1" max="30" step="1" value="2" style="font-size:12px;">
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px;">
        <div>
            <label for="prop-divider-color" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Line Color', 'zappoppop'); ?></label>
            <input type="color" data-zpp-alpha="compact" id="prop-divider-color" class="widefat zappoppop-gp-bind" data-prop="dividerColor" value="#94a3b8" style="width:100%;height:32px;padding:2px;border:1px solid #334155;border-radius:4px;background:#090d16;cursor:pointer;box-sizing:border-box;">
        </div>
        <div id="prop-divider-color2-wrap">
            <label for="prop-divider-color2" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Gradient End Color', 'zappoppop'); ?></label>
            <input type="color" data-zpp-alpha="compact" id="prop-divider-color2" class="widefat zappoppop-gp-bind" data-prop="dividerColor2" value="#3b82f6" style="width:100%;height:32px;padding:2px;border:1px solid #334155;border-radius:4px;background:#090d16;cursor:pointer;box-sizing:border-box;">
        </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px;">
        <div>
            <label for="prop-divider-width-pct" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Length (%)', 'zappoppop'); ?></label>
            <input type="number" id="prop-divider-width-pct" class="widefat zappoppop-input zappoppop-gp-bind" data-prop="dividerWidthPct" min="10" max="100" step="5" value="100" style="font-size:12px;">
        </div>
        <div>
            <label for="prop-divider-align" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Alignment', 'zappoppop'); ?></label>
            <select id="prop-divider-align" class="widefat zappoppop-input zappoppop-gp-bind" data-prop="dividerAlign" style="font-size:12px;">
                <option value="center"><?php esc_html_e('Center', 'zappoppop'); ?></option>
                <option value="left"><?php esc_html_e('Left / Top', 'zappoppop'); ?></option>
                <option value="right"><?php esc_html_e('Right / Bottom', 'zappoppop'); ?></option>
            </select>
        </div>
    </div>

    <div id="prop-divider-round-wrap" style="margin-bottom:10px;">
        <label class="zpp-sw"><input type="checkbox" id="prop-divider-round" class="zappoppop-gp-bind" data-prop="dividerRound" value="1"><span class="zpp-sw-track"></span><span><?php esc_html_e('Rounded Ends', 'zappoppop'); ?></span></label>
    </div>

    <div id="prop-divider-deco-wrap" style="border-top:1px solid #1e293b;padding-top:10px;">
        <div id="prop-divider-ornament-wrap" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px;">
            <div>
                <label for="prop-divider-ornament" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Ornament', 'zappoppop'); ?></label>
                <select id="prop-divider-ornament" class="widefat zappoppop-input zappoppop-gp-bind" data-prop="dividerOrnament" style="font-size:12px;">
                    <?php foreach (ZapPopPop_Divider::ornaments() as $zappoppop_orn_val => $zappoppop_orn_glyph) : ?>
                        <option value="<?php echo esc_attr($zappoppop_orn_val); ?>"><?php echo esc_html($zappoppop_orn_glyph . '  ' . ucfirst($zappoppop_orn_val)); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="prop-divider-orn-size" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Ornament Size (px)', 'zappoppop'); ?></label>
                <input type="number" id="prop-divider-orn-size" class="widefat zappoppop-input zappoppop-gp-bind" data-prop="dividerOrnamentSize" min="8" max="64" step="1" value="16" style="font-size:12px;">
            </div>
        </div>
        <div id="prop-divider-text-wrap" style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px;">
            <div>
                <label for="prop-divider-text" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Center Text', 'zappoppop'); ?></label>
                <input type="text" id="prop-divider-text" class="widefat zappoppop-input zappoppop-gp-bind" data-prop="dividerText" maxlength="60" value="OR" style="font-size:12px;">
            </div>
            <div>
                <label for="prop-divider-text-size" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Text Size (px)', 'zappoppop'); ?></label>
                <input type="number" id="prop-divider-text-size" class="widefat zappoppop-input zappoppop-gp-bind" data-prop="dividerTextSize" min="8" max="48" step="1" value="12" style="font-size:12px;">
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
            <div>
                <label for="prop-divider-accent" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Ornament / Text Color', 'zappoppop'); ?></label>
                <input type="color" data-zpp-alpha="compact" id="prop-divider-accent" class="widefat zappoppop-gp-bind" data-prop="dividerAccent" value="#64748b" style="width:100%;height:32px;padding:2px;border:1px solid #334155;border-radius:4px;background:#090d16;cursor:pointer;box-sizing:border-box;">
            </div>
            <div>
                <label for="prop-divider-gap" style="<?php echo esc_attr($zappoppop_div_lbl); ?>"><?php esc_html_e('Gap (px)', 'zappoppop'); ?></label>
                <input type="number" id="prop-divider-gap" class="widefat zappoppop-input zappoppop-gp-bind" data-prop="dividerGap" min="0" max="60" step="1" value="12" style="font-size:12px;">
            </div>
        </div>
    </div>
</div>
