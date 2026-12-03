<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables are local to the method that includes this file
if (!defined('ABSPATH')) {
    exit;
}

$preload_popups       = !empty($settings['preload_popups']);
$preload_events       = !empty($settings['preload_events']);
$disable_google_fonts = !empty($settings['disable_google_fonts']);
$minify_css           = !empty($settings['minify_css']);
$cache_busting        = !empty($settings['cache_busting']);
$render_delay         = isset($settings['render_delay']) ? (int) $settings['render_delay'] : 0;
$default_embed_type   = (isset($settings['default_embed_type']) && $settings['default_embed_type'] === 'onload') ? 'onload' : 'inline';
/* ZAPPOPPOP_LEGACY_TRIGGER_GLOBAL */
$legacy_trigger_load       = !isset($settings['legacy_trigger_load']) || !empty($settings['legacy_trigger_load']);
/* ZAPPOPPOP_DISPLAY_SCOPE */
$trigger_scope_default = (isset($settings['trigger_scope_default']) && $settings['trigger_scope_default'] === 'select') ? 'select' : 'site';
$trigger_scope_ids     = (isset($settings['trigger_scope_ids']) && is_array($settings['trigger_scope_ids'])) ? array_values(array_filter(array_map('absint', $settings['trigger_scope_ids']))) : [];
$legacy_trigger_load_delay = isset($settings['legacy_trigger_load_delay']) ? max(0, (int) $settings['legacy_trigger_load_delay']) : 0;
?>
<div class="zappoppop-settings-section">
    <h3><?php esc_html_e('Speed, Asset Delivery & Preload Engine', 'zappoppop'); ?></h3>
    <table class="form-table">
        <tr>
            <th scope="row"><label for="setting-default-embed-type"><?php esc_html_e('Default Embed Type', 'zappoppop'); ?></label></th>
            <td>
                <select id="setting-default-embed-type" name="settings[default_embed_type]">
                    <option value="inline" <?php selected($default_embed_type, 'inline'); ?>><?php esc_html_e('Inline Popup', 'zappoppop'); ?></option>
                    <option value="onload" <?php selected($default_embed_type, 'onload'); ?>><?php esc_html_e('Onload Popup', 'zappoppop'); ?></option>
                </select>
                <p class="description"><?php esc_html_e('Used by [zappoppop uid="xxx"] when the shortcode has no mode attribute.', 'zappoppop'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Popups Without Display Triggers', 'zappoppop'); ?></th>
            <td>
                <label>
                    <input type="checkbox" class="zpp-tgl" name="settings[legacy_trigger_load]" value="1" <?php checked($legacy_trigger_load); ?>>
                    <?php esc_html_e('Open on page load', 'zappoppop'); ?>
                </label>
                <span style="margin-left:14px;"><label for="setting-legacy-trigger-load-delay"><?php esc_html_e('Delay', 'zappoppop'); ?></label>
                <input type="number" id="setting-legacy-trigger-load-delay" name="settings[legacy_trigger_load_delay]" value="<?php echo esc_attr($legacy_trigger_load_delay); ?>" min="0" max="3600" step="1" class="small-text"> <?php esc_html_e('seconds', 'zappoppop'); ?></span>
                <p class="description"><?php esc_html_e('Applies only to popups saved before Display Triggers existed, which have no trigger settings stored. Popups you have saved with their own triggers are not affected. Turn off to keep such popups hidden until a button, link or the JS API opens them.', 'zappoppop'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="setting-trigger-scope-default"><?php esc_html_e('Default Display Location', 'zappoppop'); ?></label></th>
            <td>
                <select id="setting-trigger-scope-default" name="settings[trigger_scope_default]">
                    <option value="site" <?php selected($trigger_scope_default, 'site'); ?>><?php esc_html_e('Entire Site', 'zappoppop'); ?></option>
                    <option value="select" <?php selected($trigger_scope_default, 'select'); ?>><?php esc_html_e('Select Page or Post', 'zappoppop'); ?></option>
                </select>
                <div id="setting-trigger-scope-wrap" style="margin-top:10px;"<?php echo $trigger_scope_default === 'select' ? '' : ' hidden'; ?>>
                    <div id="setting-trigger-scope-picker" data-ids="<?php echo esc_attr(wp_json_encode($trigger_scope_ids)); ?>"></div>
                </div>
                <p class="description"><?php esc_html_e('Where popups open automatically when they have no location of their own. A popup\'s Show On setting in the builder (Popup Settings > Display Triggers) always wins. Embed codes, buttons and links are not limited.', 'zappoppop'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Popup Preloading', 'zappoppop'); ?></th>
            <td>
                <label class="zpp-tgl-row">
                    <input type="checkbox" class="zpp-tgl" name="settings[preload_popups]" value="1" <?php checked($preload_popups); ?>>
                    <?php esc_html_e('Preload published popup HTML containers in the page footer', 'zappoppop'); ?>
                </label>
                <p class="description"><?php esc_html_e('Eliminates network latency on rapid exit-intent or short countdown timers.', 'zappoppop'); ?></p>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Trigger Events Preload', 'zappoppop'); ?></th>
            <td>
                <label class="zpp-tgl-row">
                    <input type="checkbox" class="zpp-tgl" name="settings[preload_events]" value="1" <?php checked($preload_events); ?>>
                    <?php esc_html_e('Arm exit-intent, scroll, and timer event listeners immediately on DOM ready', 'zappoppop'); ?>
                </label>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('External Web Fonts', 'zappoppop'); ?></th>
            <td>
                <label class="zpp-tgl-row">
                    <input type="checkbox" class="zpp-tgl" name="settings[disable_google_fonts]" value="1" <?php checked($disable_google_fonts); ?>>
                    <?php esc_html_e('Disable external Google Fonts (Enforce local system font fallbacks & GDPR compliance)', 'zappoppop'); ?>
                </label>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Inline Minification', 'zappoppop'); ?></th>
            <td>
                <label class="zpp-tgl-row">
                    <input type="checkbox" class="zpp-tgl" name="settings[minify_css]" value="1" <?php checked($minify_css); ?>>
                    <?php esc_html_e('Minify inline popup styling rules to reduce DOM footprint', 'zappoppop'); ?>
                </label>
            </td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Asset Cache Invalidation', 'zappoppop'); ?></th>
            <td>
                <label class="zpp-tgl-row">
                    <input type="checkbox" class="zpp-tgl" name="settings[cache_busting]" value="1" <?php checked($cache_busting); ?>>
                    <?php esc_html_e('Append dynamic version stamps to popup asset URLs to bypass proxy caches', 'zappoppop'); ?>
                </label>
            </td>
        </tr>
        <tr>
            <th scope="row"><label for="setting-render-delay"><?php esc_html_e('Runtime Injection Delay', 'zappoppop'); ?></label></th>
            <td>
                <input type="number" id="setting-render-delay" name="settings[render_delay]" value="<?php echo esc_attr($render_delay); ?>" min="0" step="50" class="small-text"> ms
                <p class="description"><?php esc_html_e('Delay before initializing the frontend runtime in milliseconds (0 = immediate DOMReady execution).', 'zappoppop'); ?></p>
            </td>
        </tr>
        <?php do_action('zappoppop_settings_performance_rows', $settings); ?>
    </table>
</div>
