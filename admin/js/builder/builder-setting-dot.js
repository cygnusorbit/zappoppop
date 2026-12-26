/* ZapPopPop Builder: finds the label of a settings control and keeps a small "changed from default" dot on it (ZPP_SETTING_DOT).
 * Display only. ES5. */
(function (window) {
    'use strict';
    if (window.ZapPopPopSettingDot) { return; }
    var CTL = 'input,select,textarea', LBL = 'label,[class*="lbl"],[class*="label"]';

    function text(n) { return !!n && n.textContent.trim().length > 0; }
    function isHead(n) { return /sec-head|acc-head|acc-header|ca-head|hc-head/.test(n.className); }

    function candidate(s) {
        var q;
        if (!text(s) || s.querySelector(CTL)) { return null; }
        if (s.matches('span,strong,h4,h5,' + LBL)) { return s; }
        q = s.querySelector(LBL);
        return text(q) ? q : null;
    }

    /* The element that names a control: its own label, or the nearest title before it inside the same section. */
    function labelOf(control, root) {
        var l, p, s, c;
        if (control.id) {
            l = root.querySelector('label[for="' + control.id + '"]');
            if (text(l)) { return l; }
        }
        l = control.closest('label');
        if (l && root.contains(l) && text(l)) { return l; }
        /* some fields are captioned underneath, others sit inside a sentence */
        for (p = control, c = 0; p && p !== root && c < 2; p = p.parentElement, c++) {
            s = p.nextElementSibling;
            if (s && /sublabel/.test(s.className)) { return s; }
        }
        p = control.parentElement;
        if (control.tagName === 'SELECT' && p && Array.prototype.some.call(p.childNodes, function (n) { return n.nodeType === 3 && n.nodeValue.trim(); })) { return p; }
        for (p = control; p && p !== root; p = p.parentElement) {
            for (s = p.previousElementSibling; s; s = s.previousElementSibling) {
                if (isHead(s)) { return null; }
                c = candidate(s);
                if (c) { return c; }
            }
        }
        return null;
    }

    /* Leaves exactly one dot on each listed node and removes the others under root. */
    function sync(root, nodes) {
        var label = (window.wp && window.wp.i18n) ? window.wp.i18n.__('Changed from default', 'zappoppop') : 'Changed from default';
        Array.prototype.forEach.call(root.querySelectorAll('.zpp-set-dot'), function (dot) {
            if (nodes.indexOf(dot.parentNode) === -1) { dot.parentNode.removeChild(dot); }
        });
        nodes.forEach(function (node) {
            var dot;
            if (node.querySelector('.zpp-set-dot, .zpp-acc-dot, .zpp-ls-dot')) { return; }
            dot = document.createElement('span');
            dot.className = 'zpp-set-dot';
            dot.setAttribute('role', 'img');
            dot.setAttribute('title', label);
            dot.setAttribute('aria-label', label);
            node.appendChild(dot);
        });
    }

    window.ZapPopPopSettingDot = { labelOf: labelOf, sync: sync };
})(window);
