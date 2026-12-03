<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="cell actions">
    <button type="button" class="zpp-bar-btn" id="zappoppop-lib-cats-btn" title="<?php esc_attr_e('Manage Categories', 'zappoppop'); ?>" aria-label="<?php esc_attr_e('Manage Categories', 'zappoppop'); ?>" aria-haspopup="dialog"><span class="dashicons dashicons-admin-generic"></span></button>
    <?php $zappoppop_ai_on = (bool) apply_filters('zappoppop_builder_ai_unlocked', false); /* ZPP_LIB_AI_BTN: same button as the Builder; Pro opens the dialog, free shows a PRO label */ ?>
    <button type="button" class="zpp-bar-btn is-primary zpp-bar-ai<?php echo $zappoppop_ai_on ? '' : ' is-locked'; ?>" id="zpp-aib-open"<?php echo $zappoppop_ai_on ? '' : ' aria-disabled="true" tabindex="-1"'; ?> title="<?php echo esc_attr($zappoppop_ai_on ? __('Generate a new popup with AI', 'zappoppop') : __('Generate with AI is part of ZapPopPop Pro', 'zappoppop')); ?>">
        <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2l2.2 6.3L20.5 10l-6.3 1.7L12 18l-2.2-6.3L3.5 10l6.3-1.7L12 2zm7 12l1 2.8 2.8 1-2.8 1L19 22l-1-2.8-2.8-1 2.8-1L19 14z"/></svg>
        <span><?php esc_html_e('Generate with AI', 'zappoppop'); ?></span>
        <?php if (!$zappoppop_ai_on) : ?><span class="zpp-pro-bullet"><?php esc_html_e('PRO', 'zappoppop'); ?></span><?php endif; ?>
    </button>
    <?php do_action('zappoppop_library_toolbar'); /* ZPP_LIB_REMOTE_HOOKS */ ?>
</div>
