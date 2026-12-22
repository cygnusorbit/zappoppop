<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables are local to the method that includes this file
if (!defined('ABSPATH')) {
    exit;
}
$zappoppop_addons = ZapPopPop_Addon_Catalog::items();
if (!$zappoppop_addons) {
    return;
}
?>
<section class="zpp-ext-card zpp-ext-addons" aria-labelledby="zpp-ext-addons-title">
    <div class="zpp-ext-card-head">
        <span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span>
        <h3 id="zpp-ext-addons-title"><?php esc_html_e('Add-ons', 'zappoppop'); ?></h3>
    </div>
    <p class="zpp-ext-help"><?php esc_html_e('Add-ons are separate plugins. WordPress installs and updates them, so ZapPopPop never accepts uploaded code. Modules from an active add-on appear in the list above.', 'zappoppop'); ?></p>
    <div class="zpp-mod-notice zpp-ext-addon-info" role="note">
        <span class="dashicons dashicons-info" aria-hidden="true"></span>
        <span><?php esc_html_e('Once an add-on is activated, its module appears in the builder under Popup Settings.', 'zappoppop'); ?></span>
    </div>
    <div class="zpp-ext-grid zpp-ext-addon-grid">
        <?php $zappoppop_shown = 0; /* ZPP_ADDON_ONE_CLICK */ ?>
        <?php foreach ($zappoppop_addons as $zappoppop_it) :
            $zappoppop_status = ZapPopPop_Addon_Catalog::status($zappoppop_it);
            $zappoppop_act    = ZapPopPop_Addon_Catalog::action($zappoppop_it, $zappoppop_status);
            /* ZAPPOPPOP_ADDON_FLOW_V2: an active add-on whose module is installed is managed from the Modules list (Uninstall there) */
            $zappoppop_todo = null;
            if ($zappoppop_status === 'active') {
                foreach (ZapPopPop_Addon_Catalog::modules($zappoppop_it) as $zappoppop_mod) {
                    if ($zappoppop_mod['state'] !== 'installed') {
                        $zappoppop_todo = $zappoppop_mod;
                        break;
                    }
                }
                if (!$zappoppop_todo) {
                    continue;
                }
            }
            $zappoppop_shown++;
            
            ?>
            <div class="zpp-ext-item" data-addon="<?php echo esc_attr($zappoppop_it['slug']); ?>">
                <div class="zpp-ext-item-top">
                    <span class="zpp-ext-item-img is-empty"><span class="dashicons <?php echo esc_attr($zappoppop_it['icon']); ?>" aria-hidden="true"></span></span>
                    <div class="zpp-ext-item-head">
                        <h3 class="zpp-ext-item-name"><?php echo esc_html($zappoppop_it['name']); ?></h3>
                        <?php if ($zappoppop_it['badge'] !== '') : ?>
                            <span class="zpp-mod-pill"><?php echo esc_html($zappoppop_it['badge']); ?></span>
                        <?php endif; ?>
                        <?php if ($zappoppop_status === 'active') : ?>
                            <span class="zpp-mod-pill is-ok"><?php esc_html_e('Active', 'zappoppop'); ?></span>
                        <?php elseif ($zappoppop_status === 'inactive') : ?>
                            <span class="zpp-mod-pill is-warn"><?php esc_html_e('Inactive', 'zappoppop'); ?></span>
                        <?php else : ?>
                            <span class="zpp-mod-pill is-lock"><?php esc_html_e('Not installed', 'zappoppop'); ?></span>
                        <?php endif; ?>
                        <?php
                        /**
                         * Optional extra label on an add-on card. Structured data only (no HTML):
                         * ['label' => string, 'tone' => 'warn'|'ok', 'url' => admin URL (optional)].
                         */
                        $zappoppop_note = apply_filters('zappoppop_addon_card_note', null, $zappoppop_it, $zappoppop_status);
                        if (is_array($zappoppop_note) && isset($zappoppop_note['label']) && is_string($zappoppop_note['label']) && $zappoppop_note['label'] !== '') :
                            $zappoppop_note_tone  = (isset($zappoppop_note['tone']) && 'ok' === $zappoppop_note['tone']) ? ' is-ok' : ' is-warn';
                            $zappoppop_note_label = wp_html_excerpt($zappoppop_note['label'], 24);
                            $zappoppop_note_url   = (isset($zappoppop_note['url']) && is_string($zappoppop_note['url'])) ? esc_url_raw($zappoppop_note['url']) : '';
                            $zappoppop_note_admin = $zappoppop_note_url !== '' && 0 === strpos($zappoppop_note_url, admin_url());
                            if ($zappoppop_note_admin) :
                                ?>
                                <a class="zpp-mod-pill<?php echo esc_attr($zappoppop_note_tone); ?>" href="<?php echo esc_url($zappoppop_note_url); ?>"><?php echo esc_html($zappoppop_note_label); ?></a>
                            <?php else : ?>
                                <span class="zpp-mod-pill<?php echo esc_attr($zappoppop_note_tone); ?>"><?php echo esc_html($zappoppop_note_label); ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($zappoppop_it['description'] !== '') : ?>
                    <p class="zpp-ext-item-desc"><?php echo esc_html($zappoppop_it['description']); ?></p>
                <?php endif; ?>
                <?php if ($zappoppop_act && ($zappoppop_status === 'missing' || $zappoppop_status === 'inactive')) : ?>
                    <?php $zappoppop_showver = ($zappoppop_status === 'missing' && !empty($zappoppop_it['version'])); /* ZAPPOPPOP_ADDON_STORE_VER */ ?>
                    <div class="zpp-ext-item-actions<?php echo $zappoppop_showver ? ' zpp-ext-item-installed' : ''; ?>">
                        <?php if ($zappoppop_showver) : ?>
                            <span class="zpp-ext-item-ver"><?php
                            /* translators: %s: add-on version number */
                            echo esc_html(sprintf(__('Version: %s', 'zappoppop'), $zappoppop_it['version']));
                            ?></span>
                        <?php endif; ?>
                        <a class="button<?php echo $zappoppop_act['primary'] ? ' button-primary' : ''; ?>" href="<?php echo esc_url($zappoppop_act['url']); ?>"<?php echo $zappoppop_act['external'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?><?php echo $zappoppop_act['act'] !== '' ? ' data-zpp-act="' . esc_attr($zappoppop_act['act']) . '"' : ''; ?>>
                            <?php echo esc_html($zappoppop_act['label']); ?>
                            <?php if ($zappoppop_act['external']) : ?>
                                <span class="screen-reader-text"><?php esc_html_e('(opens in a new tab)', 'zappoppop'); ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                <?php endif; ?>
                <?php if ($zappoppop_status !== 'missing') :
                    $zappoppop_ver = ZapPopPop_Addon_Catalog::version($zappoppop_it);
                    $zappoppop_on  = ($zappoppop_status === 'active');
                    ?>
                    <div class="zpp-ext-item-actions zpp-ext-item-installed">
                        <span class="zpp-ext-item-ver">
                            <?php
                            if ($zappoppop_ver !== '') {
                                /* translators: %s: add-on version number */
                                echo esc_html(sprintf(__('Version: %s', 'zappoppop'), $zappoppop_ver));
                            }
                            ?>
                        </span>
                        <?php if ($zappoppop_todo && current_user_can('manage_options')) : ?>
                            <button type="button" class="button button-primary" data-zpp-mod-act="install" data-zpp-mod-slug="<?php echo esc_attr($zappoppop_todo['slug']); ?>" data-zpp-mod-name="<?php echo esc_attr($zappoppop_todo['name']); ?>"><?php echo ($zappoppop_todo['state'] === 'deleted') ? esc_html__('Restore', 'zappoppop') : esc_html__('Install', 'zappoppop'); ?></button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <p class="zpp-ext-empty zpp-ext-addon-nomatch" hidden><?php esc_html_e('No add-ons match your search.', 'zappoppop'); ?></p> <!-- ZAPPOPPOP_EXT_ADDON_SEARCH -->
        <?php if (!$zappoppop_shown) : ?>
            <p class="zpp-ext-help"><?php esc_html_e('All add-ons are installed. To deactivate or delete an add-on, use Plugins > Installed Plugins.', 'zappoppop'); ?></p>
        <?php endif; ?>
    </div>
</section>
