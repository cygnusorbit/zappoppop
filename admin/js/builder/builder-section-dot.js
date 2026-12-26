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
            /* the full setSettings chain, so controls filled by modules are in the snapshot too */
            S.setSettings((own && typeof own === 'object' && !$.isEmptyObject(own)) ? clone(own) : clone(pristine));
            base = clone(S.getSettings());
            snapshot();
            S.setSettings(clone(pristine));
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

    /* Canvas controls: element id -> canvasMeta property; the last two are popup settings keys. */
    var CANVAS_IDS = {
        'set-canvas-width': 'width', 'set-canvas-height': 'height', 'set-canvas-allow-overflow': 'allow_overflow', 'set-canvas-allow-overflow-edit': 'allow_overflow_edit',
        'set-canvas-close-btn': 'close_btn_enabled', 'set-canvas-autoclose': 'autoclose', 'set-canvas-bg-mode': 'bg_mode', 'set-canvas-bg-color': 'bg_color',
        'set-canvas-radius': 'canvas_radius', 'set-canvas-grad-color1': 'grad_color1', 'set-canvas-grad-color2': 'grad_color2', 'set-canvas-grad-angle': 'grad_angle',
        'set-canvas-logic-enable': 'logic_enabled', 'set-canvas-anim-appearance': 'anim_appearance', 'set-canvas-anim-duration': 'anim_duration',
        'set-canvas-anim-delay': 'anim_delay', 'set-canvas-anim-disappearance': 'anim_disappearance', 'set-canvas-anim-exit-enable': 'anim_exit_enabled'
    };
    var CANVAS_SETTING_IDS = { 'set-canvas-bg-close': 'close_on_backdrop', 'set-canvas-inline-only': 'inline_only' };
    var SKIP_CTL = '.zpp-cp-hex, [type="search"], [type="file"], [type="hidden"], [type="button"], #zappoppop-snap-object, #zappoppop-sp-key-add';
    var snap = {};

    /* identifies a control across re-renders; repeated cards share one signature */
    function sig(n) {
        var item = n.closest('.zappoppop-acc-item'), out = [item ? (item.getAttribute('data-html-module') || item.getAttribute('data-ext-module') || '') : ''];
        if (n.id) { out.push(n.id); }
        else {
            ['name', 'data-k', 'data-tt-item', 'data-tt-flag', 'data-wcc-flag', 'aria-label'].forEach(function (a) { out.push(n.getAttribute(a) || ''); });
            if (n.type === 'checkbox' || n.type === 'radio') { out.push(n.value); }
        }
        return out.join('|');
    }

    function ctlValue(n) { return (n.type === 'checkbox' || n.type === 'radio') ? n.checked : n.value; }

    function ctlDefault(n) {
        var i;
        if (n.type === 'checkbox' || n.type === 'radio') { return n.defaultChecked; }
        if (n.tagName === 'SELECT') {
            for (i = 0; i < n.options.length; i++) { if (n.options[i].defaultSelected) { return n.options[i].value; } }
            return n.options[0] ? n.options[0].value : '';
        }
        return n.defaultValue;
    }

    function snapshot() {
        Array.prototype.forEach.call(document.querySelectorAll('#zappoppop-settings-drawer .zappoppop-acc-item input, #zappoppop-settings-drawer .zappoppop-acc-item select, #zappoppop-settings-drawer .zappoppop-acc-item textarea'), function (n) {
            var k = sig(n);
            if (!Object.prototype.hasOwnProperty.call(snap, k)) { snap[k] = ctlValue(n); }
        });
    }

    function canvasDiffers(n, p) {
        var core = window.ZapPopPopBuilderCore, all = core && core.state && core.state.canvasMeta, own = saved().canvasMeta || {},
            defs = Object.prototype.hasOwnProperty.call(ANIM, p) ? ANIM : META;
        if (!all || !all[n]) { return false; }
        return !same(metaValue(all[n], p, defs[p]), metaValue(own[n] || {}, p, defs[p]));
    }

    function controlChanged(n, now, canvas) {
        var k;
        if (Object.prototype.hasOwnProperty.call(CANVAS_IDS, n.id)) { return canvasDiffers(canvas, CANVAS_IDS[n.id]); }
        if (Object.prototype.hasOwnProperty.call(CANVAS_SETTING_IDS, n.id)) { return keysChanged(now, [CANVAS_SETTING_IDS[n.id]]); }
        if (/^set-canvas-/.test(n.id)) { return false; }
        if (n.type === 'radio' && !n.checked) { return false; }
        k = sig(n);
        return !same(ctlValue(n), Object.prototype.hasOwnProperty.call(snap, k) ? snap[k] : ctlDefault(n));
    }

    /* Returns true when at least one control of the section is marked. */
    function markSettings($item, now, on) {
        var H = window.ZapPopPopSettingDot, $active = $('#zappoppop-canvas-bullets-container .zappoppop-canvas-bullet.active'),
            canvas = $active.attr('data-canvas') || 1, root = $item[0], nodes = [], found = false;
        if (!H) { return false; }
        if (on) {
            $item.find('input, select, textarea').not(SKIP_CTL).each(function () {
                var l;
                if (!controlChanged(this, now, canvas)) { return; }
                found = true;
                l = H.labelOf(this, root);
                if (l && nodes.indexOf(l) === -1) { nodes.push(l); }
            });
        }
        /* canvases other than the selected one that differ are marked on their bullet */
        $item.find('.zappoppop-canvas-bullet[data-canvas]').each(function () {
            var n = this.getAttribute('data-canvas'), p;
            for (p in META) { if (Object.prototype.hasOwnProperty.call(META, p) && canvasDiffers(n, p)) { nodes.push(this); return; } }
        });
        H.sync(root, nodes);
        return found;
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
            /* sections with no mapped keys rely on their controls alone */
            var map = window.zappoppop_section_keys || {}, slug = $item.attr('data-html-module'),
                unmapped = !!slug && slug !== 'acc-animation' && !$item.find('#set-canvas-name').length && !(map[slug] || []).length,
                on = sectionChanged($item, now), marked = markSettings($item, now, on || unmapped);
            paint($item.children('.zappoppop-acc-header'), on || (unmapped && marked));
        });
    }

    S.setSettings = function () {
        capture();
        return origSet.apply(this, arguments);
    };

    $(function () {
        window.setTimeout(capture, 0);
        window.setInterval(refresh, 400);
    });
})(window, window.jQuery);
