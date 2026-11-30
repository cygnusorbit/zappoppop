/**
 * ZapPopPop Library: user templates (Use / Delete). ES5, cross-browser.
 */
(function (window, $) {
    'use strict';

    function vars() {
        return window.zappoppop_lib_vars || window.zappoppop_vars || { ajax_url: (typeof ajaxurl !== 'undefined' ? ajaxurl : '/wp-admin/admin-ajax.php'), nonce: '' };
    }

    function decorate() {
        $('.zappoppop-usertpl-use').each(function () {
            var $use = $(this);
            if ($use.closest('.zappoppop-tpl-card').attr('data-preset') === '1') { return; }
            if ($use.siblings('.zappoppop-usertpl-del').length) { return; }
            $('<button type="button" class="button button-small zappoppop-usertpl-del" style="color:#b32d2e;">Delete</button>')
                .attr('data-id', $use.attr('data-id'))
                .insertAfter($use);
        });
    }

    $(function () {
        decorate();

        $(document).on('click', '.zappoppop-usertpl-use', function (e) {
            e.preventDefault();
            var $b = $(this), orig = $b.text(), v = vars();
            if ($b.prop('disabled')) { return; }
            $b.prop('disabled', true).text('Creating...');
            $.ajax({
                url: v.ajax_url, type: 'POST', dataType: 'json',
                data: { action: 'zappoppop_template_use', nonce: v.nonce, id: $b.attr('data-id') },
                success: function (res) {
                    if (res && res.success && res.data && res.data.redirect) {
                        window.location.href = res.data.redirect;
                    } else {
                        window.alert((res && res.data && res.data.message) || wp.i18n.__('Could not use template.', 'zappoppop'));
                        $b.prop('disabled', false).text(orig);
                    }
                },
                error: function () { window.alert(wp.i18n.__('Server error.', 'zappoppop')); $b.prop('disabled', false).text(orig); }
            });
        });

        /* ZAPPOPPOP_PRESET_HIDE: restore every deleted bundled template */
        $(document).on('click', '.zappoppop-restore-presets', function (e) {
            e.preventDefault();
            var v = vars();
            $.ajax({
                url: v.ajax_url, type: 'POST', dataType: 'json',
                data: { action: 'zappoppop_template_restore_presets', nonce: v.nonce },
                success: function (res) {
                    if (res && res.success) { window.location.reload(); }
                    else { window.alert((res && res.data && res.data.message) || wp.i18n.__('Restore failed.', 'zappoppop')); }
                },
                error: function () { window.alert(wp.i18n.__('Server error.', 'zappoppop')); }
            });
        });

        $(document).on('click', '.zappoppop-usertpl-del', function (e) {
            e.preventDefault();
            var zppIsPreset = $(this).closest('.zappoppop-tpl-card').attr('data-preset') === '1'; /* ZPP_LIB_POLISH */
            var zppMsg = zppIsPreset ? wp.i18n.__('Remove this template from the Library? You can bring it back any time with Restore.', 'zappoppop') : wp.i18n.__('Delete this template permanently? Popups already created from it are not affected.', 'zappoppop');
            if (!window.confirm(zppMsg)) { return; }
            var $b = $(this), v = vars();
            $.ajax({
                url: v.ajax_url, type: 'POST', dataType: 'json',
                data: { action: 'zappoppop_template_delete', nonce: v.nonce, id: $b.attr('data-id') },
                success: function (res) {
                    if (res && res.success) { $b.closest('.zappoppop-tpl-card').remove(); }
                    else { window.alert((res && res.data && res.data.message) || wp.i18n.__('Delete failed.', 'zappoppop')); }
                }
            });
        });
    });
})(window, jQuery);
