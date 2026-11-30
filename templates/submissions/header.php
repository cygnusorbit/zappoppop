<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- template variables are local to the method that includes this file
if (!defined('ABSPATH')) {
    exit;
}
$zappoppop_total     = isset($submissions) ? count($submissions) : 0;
$zappoppop_confirmed = 0;
$zappoppop_unread    = 0;
if (!empty($submissions)) {
    foreach ($submissions as $__s) {
        if (empty($__s->is_read)) {
            $zappoppop_unread++;
        }
        if ($__s->status === 'confirmed') {
            $zappoppop_confirmed++;
        }
    }
}
$zappoppop_pending = $zappoppop_total - $zappoppop_confirmed;
?>
<?php ZapPopPop_Inline_Assets::style('submissions-header'); ?><?php
$bar_title   = __('Submissions', 'zappoppop');
$bar_icon    = 'dashicons-email-alt';
$bar_actions = ZAPPOPPOP_PATH . 'templates/submissions/bar-actions.php';
$bar_popup_page = 'zappoppop-submissions';
?>
<h1 class="screen-reader-text"><?php esc_html_e('Submissions', 'zappoppop'); ?></h1>
<div class="zappoppop-dash" style="margin:0 0 20px;max-width:none;">
    <?php include ZAPPOPPOP_PATH . 'templates/partials/dash-bar.php'; ?>
</div>
<div id="zappoppop-subs-notice" style="display:none;" class="notice is-dismissible"></div>
<?php
$zappoppop_tab_base   = admin_url('admin.php?page=zappoppop-submissions');
$zappoppop_tab_counts = [];
$zappoppop_tab_total  = 0;
if (!empty($all_popups) || true) {
    $__rows = $wpdb->get_results("SELECT popup_uid, COUNT(*) AS c FROM {$wpdb->prefix}zappoppop_submissions GROUP BY popup_uid");
    foreach ((array) $__rows as $__r) {
        $zappoppop_tab_counts[(string) $__r->popup_uid] = (int) $__r->c;
        $zappoppop_tab_total += (int) $__r->c;
    }
}
?>
<?php /* ZPP_SUBS_POPUP_DD: popup tabs replaced by a searchable dropdown (default "All popups") */
$zappoppop_dd_label = __('All popups', 'zappoppop');
$zappoppop_dd_count = (int) $zappoppop_tab_total;
foreach ((array) $all_popups as $__p) {
    if ($sel_uid !== '' && $sel_uid === $__p->uid) {
        $zappoppop_dd_label = $__p->title ? $__p->title : $__p->uid;
        $zappoppop_dd_count = isset($zappoppop_tab_counts[$__p->uid]) ? (int) $zappoppop_tab_counts[$__p->uid] : 0;
    }
}
?>
<div class="zappoppop-popup-dd" id="zappoppop-subs-popup-dd">
    <button type="button" class="zappoppop-popup-dd-btn" id="zappoppop-popup-dd-btn" aria-haspopup="listbox" aria-expanded="false" aria-controls="zappoppop-popup-dd-panel" aria-label="<?php echo esc_attr__('Select popup', 'zappoppop'); ?>">
        <span class="zappoppop-popup-dd-label"><?php echo esc_html($zappoppop_dd_label); ?></span>
        <small class="zappoppop-popup-dd-count">(<?php echo (int) $zappoppop_dd_count; ?>)</small>
        <span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span>
    </button>
    <div class="zappoppop-popup-dd-panel" id="zappoppop-popup-dd-panel">
        <div class="zappoppop-popup-dd-search">
            <input type="search" id="zappoppop-popup-dd-search" autocomplete="off" placeholder="<?php echo esc_attr__('Search popups...', 'zappoppop'); ?>" aria-label="<?php echo esc_attr__('Search popups', 'zappoppop'); ?>">
        </div>
        <ul class="zappoppop-popup-dd-list" role="listbox" aria-label="<?php echo esc_attr__('Select popup', 'zappoppop'); ?>">
            <li role="option" class="zappoppop-popup-dd-item<?php echo $sel_uid === '' ? ' is-active' : ''; ?>" aria-selected="<?php echo $sel_uid === '' ? 'true' : 'false'; ?>" data-name="<?php echo esc_attr(strtolower(__('All popups', 'zappoppop'))); ?>"><a href="<?php echo esc_url($zappoppop_tab_base); ?>"><span class="n"><?php esc_html_e('All popups', 'zappoppop'); ?></span> <small>(<?php echo (int) $zappoppop_tab_total; ?>)</small></a></li>
            <?php foreach ((array) $all_popups as $__p) : $__on = ($sel_uid === $__p->uid); $__t = $__p->title ? $__p->title : $__p->uid; ?>
                <li role="option" class="zappoppop-popup-dd-item<?php echo $__on ? ' is-active' : ''; ?>" aria-selected="<?php echo $__on ? 'true' : 'false'; ?>" data-name="<?php echo esc_attr(strtolower($__t . ' ' . $__p->uid)); ?>"><a href="<?php echo esc_url(add_query_arg('popup_uid', rawurlencode($__p->uid), $zappoppop_tab_base)); ?>"><span class="n"><?php echo esc_html($__t); ?></span> <small>(<?php echo isset($zappoppop_tab_counts[$__p->uid]) ? (int) $zappoppop_tab_counts[$__p->uid] : 0; ?>)</small></a></li>
            <?php endforeach; ?>
        </ul>
        <div class="zappoppop-popup-dd-empty"><?php esc_html_e('No popups found.', 'zappoppop'); ?></div>
    </div>
    <?php /* data source for the export modal (popup name lookup); never shown */ ?>
    <select id="zappoppop-subs-popup-filter" tabindex="-1" aria-hidden="true" style="display:none" data-base="<?php echo esc_url($zappoppop_tab_base); ?>">
        <option value=""><?php echo esc_html__('All popups', 'zappoppop'); ?></option>
        <?php foreach ((array) $all_popups as $__p) : ?>
            <option value="<?php echo esc_attr($__p->uid); ?>" <?php selected($sel_uid, $__p->uid); ?>><?php echo esc_html($__p->title ? $__p->title : $__p->uid); ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="zappoppop-subs-toolbar">
    <div class="zappoppop-subs-tabs" id="zappoppop-subs-tabs">
        <button type="button" class="active" data-filter="all"><?php esc_html_e('All', 'zappoppop'); ?> <small>(<span data-count="all"><?php echo (int) $zappoppop_total; ?></span>)</small></button>
        <button type="button" data-filter="unread"><?php esc_html_e('Unread', 'zappoppop'); ?> <small>(<span data-count="unread"><?php echo (int) $zappoppop_unread; ?></span>)</small></button>
        <button type="button" data-filter="pending"><?php esc_html_e('Pending', 'zappoppop'); ?> <small>(<span data-count="pending"><?php echo (int) $zappoppop_pending; ?></span>)</small></button>
        <button type="button" data-filter="confirmed"><?php esc_html_e('Confirmed', 'zappoppop'); ?> <small>(<span data-count="confirmed"><?php echo (int) $zappoppop_confirmed; ?></span>)</small></button>
    </div>
    <div class="zappoppop-subs-searchbox">
        <span class="dashicons dashicons-tag" style="color:#50575e;"></span>
        <input type="search" id="zappoppop-subs-search" placeholder="">
        <button type="button" class="button button-primary" id="zappoppop-subs-search-btn"><?php esc_html_e('Search', 'zappoppop'); ?></button>
    </div>
</div>
