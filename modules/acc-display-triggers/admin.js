/* Display Triggers: Inspector DOM <-> JS settings model.
 * Wraps getSettings / setSettings so the accordion is saved to and restored from
 * settings.triggers, settings.exit_intent_sensitivity and settings.scroll_depth.
 * Only loaded while the module is installed; nothing in the builder core depends on it. */
(function ($) {
    'use strict';
    var S = window.ZapPopPopBuilderSettings;
    if (!S || S._dispTrigWrapped) { return; }
    S._dispTrigWrapped = true;

    function clamp(v, lo, hi, def) {
        v = parseInt(v, 10);
        if (isNaN(v)) { v = def; }
        return Math.max(lo, Math.min(hi, v));
    }

    function flag(v) {
        return !!v && v !== 'false' && v !== '0';
    }

    function dimSubs() {
        $('.zappoppop-trig-sub[data-for]').each(function () {
            var on = $('#' + $(this).attr('data-for')).is(':checked');
            $(this).toggleClass('is-off', !on); /* visual hint only, never disabled */
        });
        $('#trig-load-delay, #set-exit-intent-sensitivity, #set-trigger-scroll-depth, #trig-repeat-hours')
            .prop('disabled', false).prop('readOnly', false);
        /* hint: shown only while every display trigger is OFF */
        var any = $('#trig-load, #trig-always, #trig-always-embed, #trig-exit, #trig-scroll').filter(':checked').length > 0;
        $('#trig-none-note').toggle(!any);
    }

    /* ZAPPOPPOP_DISPLAY_SCOPE: Show On (Entire Site / Select Page or Post). A popup without its own value starts from Settings > Performance. */
    var scopeIds = [];
    var scopePick = null;

    function scopeDefaults() {
        var v = window.zappoppop_picker_vars || {};
        return { on: v.default_scope === 'select' ? 'select' : 'site', ids: $.isArray(v.default_ids) ? v.default_ids : [] };
    }

    function ensurePicker() {
        if (scopePick || !window.ZapPopPopPagePicker) { return; }
        var $host = $('#trig-display-picker');
        if (!$host.length) { return; }
        scopePick = window.ZapPopPopPagePicker.mount($host, { ids: scopeIds, onChange: function (ids) { scopeIds = ids; } });
    }

    function scopeToggle() {
        var sel = $('#trig-display-on').val() === 'select';
        $('#trig-display-wrap').prop('hidden', !sel);
        if (sel) { ensurePicker(); }
    }

    var origGet = S.getSettings, origSet = S.setSettings;

    S.getSettings = function () {
        var out = origGet.apply(this, arguments) || {};
        var pct = clamp($('#set-trigger-scroll-depth').val(), 1, 100, 50);
        out.triggers = $.extend(out.triggers || {}, {
            load: $('#trig-load').is(':checked'),
            load_delay: clamp($('#trig-load-delay').val(), 0, 3600, 0),
            exit: $('#trig-exit').is(':checked'),
            scroll: $('#trig-scroll').is(':checked'),
            scroll_val: pct, /* renderer reads this first */
            always: $('#trig-always').is(':checked'),
            always_embed: $('#trig-always-embed').is(':checked'),
            repeat: $('#trig-repeat').is(':checked'),
            repeat_hours: clamp($('#trig-repeat-hours').val(), 1, 720, 24),
            display_on: $('#trig-display-on').val() === 'select' ? 'select' : 'site', /* ZAPPOPPOP_DISPLAY_SCOPE */
            display_ids: scopeIds.slice()
        });
        delete out.triggers.adblock; /* retired triggers: strip old saved values */
        delete out.triggers.backbutton;
        delete out.triggers.back;
        out.scroll_depth = pct; /* legacy fallback stays identical */
        out.exit_intent_sensitivity = clamp($('#set-exit-intent-sensitivity').val(), 1, 200, 20);
        return out;
    };

    S.setSettings = function (settings) {
        var r = origSet.apply(this, arguments);
        if (settings) {
            /* ZAPPOPPOP_TRIGGER_LEGACY: no stored triggers = legacy popup that opens on page load (same as the frontend renderer); always re-sync every toggle so nothing stale survives a popup switch */
            var t = (settings.triggers && !$.isEmptyObject(settings.triggers)) ? settings.triggers : { load: true, load_delay: 0 };
            $('#trig-load').prop('checked', flag(t.load));
            $('#trig-exit').prop('checked', flag(t.exit));
            $('#trig-scroll').prop('checked', flag(t.scroll));
            $('#trig-always').prop('checked', flag(t.always));
            $('#trig-always-embed').prop('checked', flag(t.always_embed));
            $('#trig-repeat').prop('checked', flag(t.repeat));
            $('#trig-repeat-hours').val(clamp(t.repeat_hours, 1, 720, 24));
            var pct = clamp(t.scroll_val || settings.scroll_depth, 1, 100, 50);
            $('#set-trigger-scroll-depth, #trig-scroll-val').val(pct);
            $('#trig-load-delay').val(clamp(t.load_delay, 0, 3600, 0));
            if (settings.exit_intent_sensitivity) {
                $('#set-exit-intent-sensitivity').val(clamp(settings.exit_intent_sensitivity, 1, 200, 20));
            }
        }
        /* ZAPPOPPOP_DISPLAY_SCOPE: always re-sync Show On so nothing stale survives a popup switch */
        var st = (settings && settings.triggers && typeof settings.triggers === 'object') ? settings.triggers : {};
        var own = (st.display_on === 'select' || st.display_on === 'site');
        var sd = scopeDefaults();
        var onVal = own ? st.display_on : sd.on;
        var idList = own ? st.display_ids : sd.ids;
        scopeIds = $.grep($.isArray(idList) ? idList : [], function (v) { return parseInt(v, 10) > 0; });
        $('#trig-display-on').val(onVal);
        if (scopePick) { scopePick.set(scopeIds); }
        scopeToggle();
        dimSubs();
        return r;
    };

    function syncState() {
        var core = window.ZapPopPopBuilderCore;
        var pct = clamp($('#set-trigger-scroll-depth').val(), 1, 100, 50);
        if (core && core.state) {
            core.state.settings = core.state.settings || {};
            core.state.settings.exit_intent_sensitivity = clamp($('#set-exit-intent-sensitivity').val(), 1, 200, 20);
            core.state.settings.scroll_depth = pct;
        }
        $('#trig-scroll-val').val(pct);
    }

    $(document)
        .off('input.zppTrig change.zppTrig', '#set-exit-intent-sensitivity, #set-trigger-scroll-depth, #trig-load-delay, #trig-repeat-hours')
        .on('input.zppTrig change.zppTrig', '#set-exit-intent-sensitivity, #set-trigger-scroll-depth, #trig-load-delay, #trig-repeat-hours', syncState)
        .off('change.zppTrigDim', '#trig-load, #trig-exit, #trig-scroll, #trig-repeat, #trig-always, #trig-always-embed')
        .on('change.zppTrigDim', '#trig-load, #trig-exit, #trig-scroll, #trig-repeat, #trig-always, #trig-always-embed', dimSubs)
        .off('change.zppAlwaysPair', '#trig-always, #trig-always-embed')
        .on('change.zppAlwaysPair', '#trig-always, #trig-always-embed', function () {
            if (!this.checked) { return; }
            $(this.id === 'trig-always' ? '#trig-always-embed' : '#trig-always').prop('checked', false);
        });

    $(document).off('change.zppScope', '#trig-display-on').on('change.zppScope', '#trig-display-on', scopeToggle); /* ZAPPOPPOP_DISPLAY_SCOPE */

    $(function () { setTimeout(dimSubs, 350); });
})(jQuery);
