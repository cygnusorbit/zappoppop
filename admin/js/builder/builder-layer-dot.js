/* ZapPopPop Builder: pink dot on Layer Settings blocks and tabs that differ from the layer type's default (ZPP_LAYER_DOT).
 * Default = what a new layer of this type gets: built-in + factory file + "Save Layer Settings as Default".
 * Display only: the defaults come from a throw-away spawn (side effects suppressed); the model is never changed. ES5. */
(function (window, $) {
    'use strict';
    if (!$ || window.ZapPopPopLayerDots) { return; }

    /* identity, position and unique ids are never "a changed setting" */
    var SKIP = { id: 1, type: 1, name: 1, left: 1, top: 1, right: 1, bottom: 1, x: 1, y: 1, zIndex: 1, locked: 1, hidden: 1, custom_settings: 1, fieldId: 1, fieldName: 1, field_id: 1, field_name: 1 };
    /* controls without data-prop: element id -> model key */
    var IDS = { 'prop-anim-in': 'animIn', 'prop-anim-start': 'animStart', 'prop-anim-duration': 'animDuration', 'prop-anim-delay': 'animDelay', 'prop-gp-required': 'required', 'prop-gp-required-msg': 'requiredMessage', 'prop-gp-autocomplete': 'autocomplete',
        'prop-logic-enabled': 'logicEnabled', 'prop-logic-action': 'logicAction', 'prop-logic-match': 'logicMatch', 'prop-route-value': 'routeValue', 'prop-route-label': 'routeLabel', 'prop-route-blank': 'linkBlank', 'prop-route-nofollow': 'nofollow', 'prop-logic-goto-canvas': 'goto_canvas',
        'prop-default-value': 'defaultValue', 'prop-dynamic-default': 'dynamicDefault', 'prop-dynamic-param': 'paramName', 'prop-readonly': 'readOnly', 'prop-save-to-db': 'saveToDb',
        'prop-input-mask': 'inputMask', 'prop-validator-equal': 'validatorEqual', 'prop-validator-list': 'validatorList', 'prop-fl-show': 'showFieldLabel', 'prop-fl-color': 'fieldLabelColor', 'prop-fl-text-color': 'fieldLabelTextColor', 'prop-fl-pos': 'fieldLabelPosition', 'prop-fs-bg': 'fieldBgColor', 'prop-fs-bd': 'fieldBorderColor', 'prop-fs-ph': 'fieldPlaceholderColor', 'prop-size-width': 'width', 'prop-size-height': 'height', 'prop-width': 'width', 'prop-height': 'height' };
    /* checkbox groups without an id */
    var CLASSES = { 'prop-filter-chk': 'filters', 'prop-validator-chk': 'validators' };
    /* what the Inspector shows when a new layer does not carry the key */
    var MISSING = { fieldLabelTextColor: '#334155', fieldLabelPosition: 'outside', fieldBgColor: '#ffffff', fieldBorderColor: '#cbd5e1', fieldPlaceholderColor: '#64748b', saveToDb: true, logicAction: 'show', logicMatch: 'all', goto_canvas: 2 };
    var EXTRA = { logic: ['logicEnabled', 'logicRules', 'buttonAction', 'linkUrl'], style: ['textAlign', 'bgOverlays', 'fxTransforms', 'fxFilters'], data: ['defaultValue', 'dynamicDefault', 'paramName', 'readOnly', 'saveToDb'], advanced: ['inputMask', 'errorMessage', 'validators', 'filters'] };
    var cache = {};

    function core() { return window.ZapPopPopBuilderCore || null; }
    function cid(v) { return String(v || '').replace(/^zappoppop-el-/, '').replace(/^el-/, '').trim(); }
    function drawer() { return document.getElementById('zappoppop-inspector-drawer'); }
    function activeEl() {
        var c = core(), id, list, i;
        if (!c || !c.state) { return null; }
        id = cid(c.state.activeId);
        if (!id) { return null; }
        list = (c.state.canvases && c.state.canvases[c.state.currentCanvas || 1]) || [];
        for (i = 0; i < list.length; i++) { if (list[i] && cid(list[i].id) === id) { return list[i]; } }
        return null;
    }

    function spawn(type) {
        var cv = window.ZapPopPopBuilderCanvas, c = core(), list, L, I, SP, saved, made = null;
        if (!cv || typeof cv.addElement !== 'function' || !c || !c.state || !cv.getActiveElements) { return null; }
        list = cv.getActiveElements();
        if (!list) { return null; }
        L = window.ZapPopPopBuilderLayers; I = window.ZapPopPopBuilderInspector; SP = window.ZapPopPopSpawnPlace;
        saved = { render: cv.renderCanvas, history: c.pushHistory, layers: L && L.renderLayers, open: I && I.open, place: SP && SP.place, active: c.state.activeId, len: list.length };
        try {
            cv.renderCanvas = function () {};
            c.pushHistory = function () {};
            if (L) { L.renderLayers = function () {}; }
            if (I) { I.open = function () {}; }
            if (SP) { SP.place = function () {}; }
            window.__zppFactorySpawn = true;
            cv.addElement(type, 0, 0);
            made = list.length > saved.len ? JSON.parse(JSON.stringify(list[list.length - 1])) : null;
        } catch (e) {
            made = null;
        } finally {
            window.__zppFactorySpawn = false;
            cv.renderCanvas = saved.render; c.pushHistory = saved.history;
            if (L) { L.renderLayers = saved.layers; }
            if (I) { I.open = saved.open; }
            if (SP) { SP.place = saved.place; }
            c.state.activeId = saved.active;
            while (list.length > saved.len) { list.pop(); }
        }
        return made;
    }

    function defaultsFor(type) {
        var sig = type + '|' + JSON.stringify((window.zappoppop_vars && window.zappoppop_vars.layer_defaults) || {}), made, D;
        if (cache[type] && cache[type].sig === sig) { return cache[type].def; }
        made = spawn(type);
        if (!made) { return null; }
        D = window.ZapPopPopLayerDefaults;
        if (D) { ['basic', 'style', 'logic', 'data', 'advanced'].forEach(function (t) { D.applyTo(made, t); }); }
        cache[type] = { sig: sig, def: made };
        return made;
    }

    function norm(v) {
        var out, keys, i, n;
        if (v === true || v === 'true') { return 1; }
        if (v === false || v === 'false' || v === null || v === undefined || v === '' || v === 'none' || v === 'inherit') { return 0; }
        if (typeof v === 'string') {
            if (/^-?\d+(\.\d+)?(px)?$/.test(v)) { return parseFloat(v); }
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
            if (keys[i] === 'id') { continue; }
            n = norm(v[keys[i]]);
            if (n !== 0) { out[keys[i]] = n; }
        }
        return Object.keys(out).length ? out : 0;
    }

    function initial(node) {
        var t = (node.type || '').toLowerCase(), i;
        if (t === 'checkbox' || t === 'radio') { return node.defaultChecked; }
        if (node.tagName === 'SELECT') {
            for (i = 0; i < node.options.length; i++) { if (node.options[i].defaultSelected) { return node.options[i].value; } }
            return node.options[0] ? node.options[0].value : '';
        }
        return node.defaultValue;
    }

    function keyOf(n) {
        var key = n.getAttribute('data-prop') || IDS[n.id], c;
        if (key) { return key; }
        for (c in CLASSES) { if (n.classList.contains(c)) { return CLASSES[c]; } }
        return null;
    }

    /* tick order is not a change */
    function val(key, v) { return norm((key === 'filters' || key === 'validators') && $.isArray(v) ? v.slice().sort() : v); }

    function changed(el, def, key, node) {
        var now = val(key, el[key]), has = Object.prototype.hasOwnProperty.call(def, key);
        if (SKIP[key] || !Object.prototype.hasOwnProperty.call(el, key)) { return false; }
        if (JSON.stringify(now) === JSON.stringify(val(key, def[key]))) { return false; }
        if (!has && Object.prototype.hasOwnProperty.call(MISSING, key)) { return JSON.stringify(now) !== JSON.stringify(norm(MISSING[key])); }
        /* a key the new layer does not carry yet: the control's own starting value is also a default */
        if (!has && (now === 0 || (node && JSON.stringify(now) === JSON.stringify(norm(initial(node)))))) { return false; }
        return true;
    }

    function headers(pane) {
        return Array.prototype.filter.call(pane.querySelectorAll('[class*="head"]'), function (h) {
            if (!h.offsetParent) { return false; }
            return /sec-head/.test(h.className) || window.getComputedStyle(h, '::after').content !== 'none';
        });
    }

    /* controls of a hidden per-type panel belong to another layer type */
    function otherType(n, pane) {
        var p = n.parentNode;
        while (p && p !== pane) {
            if (/^panel-elem-/.test(p.id || '') && p.style.display === 'none') { return true; }
            p = p.parentNode;
        }
        return false;
    }

    function controls(root) {
        var sel = 'input,select,textarea', list = Array.prototype.slice.call(root.querySelectorAll(sel));
        if (root.matches && root.matches(sel)) { list.push(root); }
        return list;
    }

    /* a title that sits directly in the tab pane owns the rows after it; otherwise it owns its own section */
    function scope(head, pane) {
        var out = [], n;
        if (head.parentNode !== pane) { return [head.parentNode]; }
        for (n = head.nextElementSibling; n; n = n.nextElementSibling) {
            if (n.querySelector('[class*="head"]') || /sec-head|acc-head|ca-head|hc-head/.test(n.className)) { break; }
            out.push(n);
        }
        return out;
    }

    function blockDiff(head, pane, el, def) {
        var out = [];
        scope(head, pane).forEach(function (root) {
            controls(root).forEach(function (n) {
                var key = keyOf(n);
                if (key && !otherType(n, pane) && changed(el, def, key, n)) { out.push(key); }
            });
        });
        return out;
    }

    function paint(node, on) {
        var dot = null, i, label;
        for (i = 0; i < node.children.length; i++) { if (node.children[i].classList.contains('zpp-ls-dot')) { dot = node.children[i]; } }
        if (on === !!dot) { return; }
        if (!on) { node.removeChild(dot); return; }
        label = (window.wp && window.wp.i18n) ? window.wp.i18n.__('Changed from default', 'zappoppop') : 'Changed from default';
        dot = document.createElement('span');
        dot.className = 'zpp-ls-dot';
        dot.setAttribute('role', 'img');
        dot.setAttribute('title', label);
        dot.setAttribute('aria-label', label);
        node.appendChild(dot);
    }

    function paneTab(pane) { return pane.id.replace('insp-tab-', ''); }

    function refresh(report) {
        var d = drawer(), el = activeEl(), def;
        if (!d || !el || !d.offsetParent && !d.classList.contains('open')) { return; }
        def = defaultsFor(String(el.type || ''));
        if (!def) { return; }
        Array.prototype.forEach.call(d.querySelectorAll('[id^="insp-tab-"]'), function (pane) {
            var tab = paneTab(pane), any = false, btn, marks = [], H = window.ZapPopPopSettingDot;
            headers(pane).forEach(function (h) {
                var diff = blockDiff(h, pane, el, def);
                paint(h, diff.length > 0);
                if (diff.length) { any = true; if (report) { report.push(tab + ' > ' + h.textContent.trim().slice(0, 30) + ': ' + diff.join(' ')); } }
            });
            (EXTRA[tab] || []).forEach(function (k) { if (changed(el, def, k)) { any = true; if (report) { report.push(tab + ' tab: ' + k); } } });
            Array.prototype.forEach.call(pane.querySelectorAll('input,select,textarea'), function (n) {
                var k = keyOf(n);
                var l;
                if (k && !otherType(n, pane) && changed(el, def, k, n)) {
                    any = true;
                    if (report) { report.push(tab + ' tab: ' + k); }
                    l = H && H.labelOf(n, pane);
                    if (l && marks.indexOf(l) === -1) { marks.push(l); }
                }
            });
            if (H) { H.sync(pane, marks); }
            btn = d.querySelector('[data-tab="' + tab + '"], [data-target="insp-tab-' + tab + '"], [data-insp-tab="' + tab + '"]');
            if (btn) { paint(btn, any); }
        });
    }

    window.ZapPopPopLayerDots = { diff: function () { var r = []; refresh(r); return r; } };

    $(function () { window.setInterval(refresh, 500); });
})(window, window.jQuery);
