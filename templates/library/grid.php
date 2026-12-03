<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables are local to the method that includes this file
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="zappoppop-library-grid is-pg-pending" data-cols="4" style="display:grid;grid-template-columns:repeat(auto-fill, minmax(280px, 1fr));gap:20px;">
    <?php foreach ($templates as $tpl) : 
        $json_str = wp_json_encode($tpl['config']);
        ?>
        <div class="zappoppop-tpl-card" 
             data-id="<?php echo esc_attr($tpl['id']); ?>" 
             data-category="<?php echo esc_attr($tpl['category']); ?>" data-preset="<?php echo !empty($tpl['preset']) ? '1' : '0'; ?>" data-nodl="<?php echo !empty($tpl['no_download']) ? '1' : '0'; ?>" data-noedit="<?php echo !empty($tpl['no_edit']) ? '1' : '0'; ?>" 
             data-title="<?php echo esc_attr(strtolower($tpl['title'])); ?>" 
             data-desc="<?php echo esc_attr(strtolower($tpl['description'])); ?>"
             style="background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.05);display:flex;flex-direction:column;transition:transform 0.2s ease, box-shadow 0.2s ease;">
            
            <!-- Card Visual Banner / Preview Thumbnail -->
            <div style="height:150px;background:<?php echo esc_attr($tpl['bg_preview']); ?>;display:flex;align-items:center;justify-content:center;position:relative;padding:16px;">
                <?php if (!empty($tpl['image'])) : ?>
                    <img src="<?php echo esc_url($tpl['image']); ?>" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">
                <?php else : ?>
                    <span class="dashicons <?php echo esc_attr($tpl['icon']); ?>" style="font-size:48px;width:48px;height:48px;color:#ffffff;opacity:0.9;"></span>
                <?php endif; ?>
                <span class="zpp-cat-chip" style="position:absolute;top:10px;left:10px;background:rgba(0,0,0,0.4);backdrop-filter:blur(2px);color:#ffffff;padding:2px 8px;border-radius:12px;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;">
                    <?php echo esc_html($tpl['cat_label']); ?>
                </span>
                <?php if (!empty($tpl['badge']) && is_array($tpl['badge']) && empty($tpl['badge']['hide'])) :
                    $zappoppop_b  = $tpl['badge'];
                    $zappoppop_bs = (!empty($zappoppop_b['bg']) ? 'background:' . $zappoppop_b['bg'] . ';' : '') . (!empty($zappoppop_b['color']) ? 'color:' . $zappoppop_b['color'] . ';' : '');
                    ?>
                    <span class="zpp-tier-badge zpp-tier-<?php echo (isset($tpl['tier']) && $tpl['tier'] === 'pro') ? 'pro' : 'core'; ?>"<?php echo $zappoppop_bs !== '' ? ' style="' . esc_attr($zappoppop_bs) . '"' : ''; ?>><?php echo esc_html($zappoppop_b['text']); ?></span>
                <?php endif; ?>
            </div>

            <!-- Card Body -->
            <div style="padding:16px;flex:1;display:flex;flex-direction:column;">
                <h3 class="zpp-tpl-title" style="margin:0 0 6px 0;font-size:15px;font-weight:700;color:#1e293b;"><?php echo esc_html($tpl['title']); ?><?php /* ZPP_NEW_BADGE: shown for 30 days after the template was added (filter zappoppop_library_new_days) */
                    $zappoppop_new_days = max(0, (int) apply_filters('zappoppop_library_new_days', 30));
                    $zappoppop_added    = isset($tpl['added']) ? (int) $tpl['added'] : 0;
                    if ($zappoppop_added > 0 && $zappoppop_new_days > 0 && (time() - $zappoppop_added) <= $zappoppop_new_days * DAY_IN_SECONDS) : ?> <span class="zpp-new-badge"><?php esc_html_e('New', 'zappoppop'); ?></span><?php endif; ?></h3>
                <p class="zpp-tpl-desc" style="margin:0 0 14px 0;font-size:12px;color:#64748b;line-height:1.4;flex:1;"><?php echo esc_html($tpl['description']); ?></p>
                <?php if (!empty($tpl['pro_missing'])) : /* ZPP_REQUIRES */ ?><span class="zpp-needs-pro"><?php esc_html_e('Needs ZapPopPop Pro to run', 'zappoppop'); ?></span><?php endif; ?>
                
                <div class="zpp-tpl-foot" style="display:flex;align-items:center;justify-content:space-between;padding-top:12px;border-top:1px solid #f1f5f9;margin-top:auto;">
                    <span class="zpp-tpl-meta" style="font-size:11px;color:#94a3b8;font-weight:600;">
                        <?php /* translators: 1: number of elements, 2: canvas width in pixels, 3: canvas height in pixels */ printf( esc_html__( '%1$d Elements • %2$sx%3$spx', 'zappoppop' ), (int) count( $tpl['config']['elements'] ), esc_html( $tpl['config']['meta']['width'] ), esc_html( $tpl['config']['meta']['height'] ) ); ?>
                    </span>
                    <div style="display:flex;gap:6px;">
                        <?php if (!empty($tpl['remote'])) : /* ZPP_LIB_REMOTE_HOOKS: the companion plugin draws its own buttons (Preview, Download, locked) */
                            do_action('zappoppop_library_card_actions', $tpl);
                        else : ?>
                        <button type="button" class="button button-small zappoppop-tpl-preview-btn" 
                                data-id="<?php echo esc_attr($tpl['id']); ?>"
                                data-title="<?php echo esc_attr($tpl['title']); ?>"
                                data-desc="<?php echo esc_attr($tpl['description']); ?>"
                                data-elements="<?php echo count($tpl['config']['elements']); ?>"
                                data-width="<?php echo esc_attr($tpl['config']['meta']['width']); ?>"
                                data-height="<?php echo esc_attr($tpl['config']['meta']['height']); ?>"
                                data-config='<?php echo esc_attr($json_str); ?>'>
                            <?php esc_html_e('Preview', 'zappoppop'); ?>
                        </button>
                        <button type="button" class="button button-small button-primary <?php echo (!empty($tpl['user']) || !empty($tpl['preset'])) ? 'zappoppop-usertpl-use' : 'zappoppop-tpl-import-btn'; ?>" 
                                data-id="<?php echo esc_attr($tpl['id']); ?>" 
                                data-title="<?php echo esc_attr($tpl['title']); ?>" 
                                data-config='<?php echo esc_attr($json_str); ?>'>
                            <?php esc_html_e('Select', 'zappoppop'); ?>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
