<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="cell actions">
    <button type="button" class="zpp-bar-btn" id="zappoppop-lib-cats-btn" title="<?php esc_attr_e('Manage Categories', 'zappoppop'); ?>" aria-label="<?php esc_attr_e('Manage Categories', 'zappoppop'); ?>" aria-haspopup="dialog"><span class="dashicons dashicons-admin-generic"></span></button>
    <?php do_action('zappoppop_library_toolbar'); /* ZPP_LIB_REMOTE_HOOKS */ ?>
</div>
