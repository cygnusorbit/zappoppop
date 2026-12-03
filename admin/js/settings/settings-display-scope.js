/* ZAPPOPPOP_DISPLAY_SCOPE: Settings > Performance "Default Display Location" (select + page picker). ES5. */
(function ($) {
    'use strict';
    $(function () {
        var $sel = $('#setting-trigger-scope-default');
        var $host = $('#setting-trigger-scope-picker');
        if (!$sel.length || !$host.length || !window.ZapPopPopPagePicker) { return; }
        var ids = [];
        try { ids = JSON.parse($host.attr('data-ids') || '[]'); } catch (e) { ids = []; }
        window.ZapPopPopPagePicker.mount($host, { ids: ids, name: 'settings[trigger_scope_ids]' });
        function sync() { $('#setting-trigger-scope-wrap').prop('hidden', $sel.val() !== 'select'); }
        $sel.on('change', sync);
        sync();
    });
})(jQuery);
