/* ZapPopPop Builder: pink dot on a Popup Settings section whose values differ from the new-popup default (ZPP_SECTION_DOT).
 * Default = what a new popup starts with: the factory values, overlaid with "Save as default for new popups".
 * Display only: it reads getSettings() and canvasMeta and never writes to the model. ES5. */
(function (window, $) {
    'use strict';
    if (!$) { return; }
    var S = window.ZapPopPopBuilderSettings;
    if (!S || S._sectionDot) { return; }
    S._sectionDot = true;

    var META = {
        width: 300, height: 400, bg_mode: 'solid', bg_color: '#ffffff', grad_color1: '#3b82f6', grad_color2: '#1d4ed8',
        grad_angle: 135, canvas_radius: 0, allow_overflow: false, allow_overflow_edit: false, close_btn_enabled: true,
        autoclose: 0, logic_enabled: false
    };
    var ANIM = { anim_appearance: 'fadeIn', anim_duration: 1000, anim_delay: 0, anim_disappearance: 'none', anim_exit_enabled: false };
    var CANVAS_KEYS = ['close_on_backdrop', 'inline_only'];
    var base = null, busy = false, origSet = S.setSettings;

    function saved() {
        var v = window.zappoppop_vars && window.zappoppop_vars.new_popup_defaults;
        return (v && typeof v === 'object') ? v : {};
    }

    function clone(o) { return JSON.parse(JSON.stringify(o || {})); }

    /* The first read happens before any popup or saved default is written into the drawer. Saved defaults are passed
     * through the drawer once, so both sides of the comparison have the same shape, then the drawer is put back. */
    function capture() {
        if (base || busy) { return; }
        var own = saved().settings, pristine;
        busy = true;
        try {
            pristine = clone(S.getSettings());
            if (own && typeof own === 'object' && !$.isEmptyObject(own)) {
                origSet.call(S, clone(own));
                base = clone(S.getSettings());
                origSet.call(S, clone(pristine));
            } else {
                base = pristine;
            }
        } catch (e) { base = pristine || null; }
        busy = false;
    }

    /* 1 / "1" / true are the same; an empty value is the same as a missing one. */
    function norm(v) {
        var out, keys, i, n;
        if (v === true || v === 'true') { return 1; }
        if (v === false || v === 'false' || v === null || v === undefined) { return 0; }
        if (typeof v === 'string') {
            if (v !== '' && !isNaN(v)) { return Number(v); }
            return v.charAt(0) === '#' ? v.toLowerCase() : v;
        }
        if (typeof v !== 'object') { return v; }
        if ($.isArray(v)) {
            out = [];
            for (i = 0; i < v.length; i++) { out.push(norm(v[i])); }
            return out.length ? out : 0;
        }
        out = {};
        keys = Object.keys(v).sort();
        for (i = 0; i < keys.length; i++) {
            /* card ids are random: a re-added identical card is not a change */
            if (keys[i] === 'id' && /^[a-z]{1,4}_[a-z0-9]{4,}$/i.test(v[keys[i]])) { continue; }
            n = norm(v[keys[i]]);
            if (n !== 0 && n !== '') { out[keys[i]] = n; }
        }
        return Object.keys(out).length ? out : 0;
    }

    function same(a, b) {
        a = norm(a);
        b = norm(b);
        if (a === '') { a = 0; }
        if (b === '') { b = 0; }
        return JSON.stringify(a) === JSON.stringify(b);
    }

    function metaValue(m, p, def) {
        var v = m[p];
        if (p === 'autoclose' && m.autoclose_delay !== undefined) { v = m.autoclose_delay; }
        if (v === undefined || v === null || v === '') { return def; }
        if (p === 'anim_appearance' && v === 'fade') { return 'fadeIn'; }
        if (p === 'anim_disappearance' && v === 'fade') { return 'fadeOut'; }
        return v;
    }

    /* True when any canvas differs from its default for one of the listed canvasMeta properties. */
    function metaChanged(defs) {
        var core = window.ZapPopPopBuilderCore, all = core && core.state && core.state.canvasMeta, own = saved().canvasMeta || {}, n, p, d;
        if (!all) { return false; }
        for (n in all) {
            if (!Object.prototype.hasOwnProperty.call(all, n) || !all[n]) { continue; }
            d = own[n] || {};
            for (p in defs) {
                if (Object.prototype.hasOwnProperty.call(defs, p) && !same(metaValue(all[n], p, defs[p]), metaValue(d, p, defs[p]))) { return true; }
            }
        }
        return false;
    }

    function keysChanged(now, keys) {
        var i;
        for (i = 0; i < keys.length; i++) {
            if (!same(now[keys[i]], base[keys[i]])) { return true; }
        }
        return false;
    }

    function sectionChanged($item, now) {
        var map = window.zappoppop_section_keys || {}, slug = $item.attr('data-html-module'), ext = $item.attr('data-ext-module');
        if ($item.find('#set-canvas-name').length) { return keysChanged(now, CANVAS_KEYS) || metaChanged(META); }
        if (slug === 'acc-animation') { return metaChanged(ANIM); }
        if (slug) { return keysChanged(now, map[slug] || []); }
        return ext ? keysChanged(now, [ext]) : false;
    }

    function paint($head, on) {
        var $dot = $head.children('.zpp-acc-dot'), label;
        if (on === ($dot.length > 0)) { return; }
        if (!on) { $dot.remove(); return; }
        label = (window.wp && window.wp.i18n) ? window.wp.i18n.__('Changed from default', 'zappoppop') : 'Changed from default';
        $head.append($('<span class="zpp-acc-dot" role="img"></span>').attr({ title: label, 'aria-label': label }));
    }

    function refresh() {
        var $drawer = $('#zappoppop-settings-drawer'), now;
        if (!$drawer.hasClass('open')) { return; }
        capture();
        if (!base) { return; }
        try { now = S.getSettings() || {}; } catch (e) { return; }
        $drawer.find('.zappoppop-acc-item').each(function () {
            var $item = $(this);
            paint($item.children('.zappoppop-acc-header'), sectionChanged($item, now));
        });
    }

    S.setSettings = function () {
        capture();
        return origSet.apply(this, arguments);
    };

    $(function () {
        capture();
        window.setInterval(refresh, 400);
    });
})(window, window.jQuery);
