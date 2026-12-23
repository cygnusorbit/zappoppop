/**
 * ZapPopPop Builder Registry Module: registry-token
 * Auto-generates unique "<layer-name>-<6 alnum>" ID / Merge Token names.
 */
(function(window, $) {
    'use strict';
    window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    var Reg = window.ZapPopPopElementsRegistry;
    var ALPHA = 'abcdefghijklmnopqrstuvwxyz0123456789';
    var AUTO_RE = /^(.*)-([a-z0-9]{6})$/;

    function rand6() {
        var out = '', i, n;
        var buf = null;
        try {
            if (window.crypto && window.crypto.getRandomValues) {
                buf = new Uint8Array(6);
                window.crypto.getRandomValues(buf);
            }
        } catch (e) { buf = null; }
        for (i = 0; i < 6; i++) {
            n = buf ? buf[i] : Math.floor(Math.random() * 256);
            out += ALPHA.charAt(n % ALPHA.length);
        }
        return out;
    }

    function slug(name) {
        var s = String(name || '').toLowerCase()
            .replace(/[^a-z0-9_-]+/g, '-')
            .replace(/-{2,}/g, '-')
            .replace(/^[-_]+|[-_]+$/g, '');
        return s || 'field';
    }

    function allElements() {
        var core = window.ZapPopPopBuilderCore, out = [];
        if (!core || !core.state || !core.state.canvases) return out;
        $.each(core.state.canvases, function(k, list) {
            if ($.isArray(list)) { for (var i = 0; i < list.length; i++) out.push(list[i]); }
        });
        return out;
    }

    function currentToken(el) { return String(el.fieldName || el.fieldId || el.token || ''); }

    function isTaken(tok, self) {
        var all = allElements(), low = tok.toLowerCase();
        for (var i = 0; i < all.length; i++) {
            if (all[i] === self) continue;
            if (currentToken(all[i]).toLowerCase() === low) return true;
        }
        return false;
    }

    function isFormEl(el) {
        var t = String(el.type || '').toLowerCase();
        var canon = (Reg.ALIAS_MAP && Reg.ALIAS_MAP[t]) ? Reg.ALIAS_MAP[t] : t;
        return !Reg.FORM_FAMILY || Reg.FORM_FAMILY.indexOf(canon) !== -1;
    }


    function paintToken(tok) {
        $('#prop-field-name, #prop-data-token, #gp-data-fieldname, #prop-adv-field-id').val(tok);
        $('#prop-display-token, #gp-data-token-preview').val('{' + tok + '}');
    }

    function apply(el, tok) {
        el.fieldName = tok; el.fieldId = tok; el.token = tok; el.field_name = tok;
        if (Reg.resolveElement && Reg.resolveElement() === el) {
            paintToken(tok);
        }
    }

    Reg.generateUniqueToken = function(el) {
        var base = slug(el.name || el.label || el.type), tok, guard = 0;
        return freeToken(base, el); /* ZPP_FIELD_ID_NAME */
    };

    /* Ensure one element has a valid, non-duplicate token. */
    function ensureCore(el, renamed) {
        if (!el || !isFormEl(el)) return;
        var cur = currentToken(el), base = slug(el.name || el.label || el.type), m;
        if (!cur) { apply(el, Reg.generateUniqueToken(el)); return; }
        m = AUTO_RE.exec(cur);
        if (isTaken(cur, el)) {
            var b = m ? m[1] : cur;
            var t, g = 0;
            do { t = b + '-' + rand6().slice(0, 2); g++; } while (isUsed(t, el) && g < 100);
            apply(el, t);
        } else if (el.fieldName !== cur || el.fieldId !== cur || el.token !== cur) {
            apply(el, cur);
        }
    };

    /* ZPP_FIELD_ID_NAME: the Field ID is the layer name; "-xx" is added only when that ID is taken.
       Applied when the name is committed (not per keystroke). Old IDs are kept in el.fieldAliases. */
    var RESERVED = ['date', 'time', 'url', 'page-title', 'record-id', 'ip', 'user-agent', 'wp-user-login',
        'wp-user-email', 'form-name', 'form-data', 'global-from-email', 'global-from-name', 'admin-name', 'admin-email']; /* ZPP_ADMIN_TAGS */
    var renames = []; /* [old, new] pairs made in this session */

    function isUsed(tok, self) {
        if (RESERVED.indexOf(tok) !== -1 || isTaken(tok, self)) return true;
        return allElements().some(function(o) {
            return o !== self && $.isArray(o.fieldAliases) && o.fieldAliases.indexOf(tok) !== -1;
        });
    }

    function freeToken(base, self) {
        var tok = base, guard = 0;
        while (isUsed(tok, self) && guard++ < 100) tok = base + '-' + rand6().slice(0, 2);
        return tok;
    }

    function remember(el, old, next) {
        var list = $.isArray(el.fieldAliases) ? el.fieldAliases.slice() : [];
        var low = String(old).toLowerCase();
        if (low && list.indexOf(low) === -1) list.push(low);
        el.fieldAliases = list.filter(function(a) { return a !== next; }).slice(-20);
    }

    /* Only real references: {id}, {{id}} and a logic rule's "field" */
    function swapRefs(node, pairs, key) {
        if (key === 'fieldAliases') return node;
        if (typeof node === 'string') {
            pairs.forEach(function(p) {
                if (key === 'field' && node === p[0]) node = p[1];
                node = node.split('{' + p[0] + '}').join('{' + p[1] + '}');
            });
            return node;
        }
        if (node && typeof node === 'object') {
            for (var k in node) {
                if (Object.prototype.hasOwnProperty.call(node, k)) node[k] = swapRefs(node[k], pairs, k);
            }
        }
        return node;
    }

    function refsRenamed(old, next) {
        var core = window.ZapPopPopBuilderCore;
        renames.push([old, next]);
        if (core && core.state) swapRefs(core.state.canvases, [[old, next]]);
    }

    function followName(el) {
        if (!el || !isFormEl(el)) return;
        var cur = currentToken(el), base = slug(el.name || el.label || el.type), next;
        if (!cur) { ensureCore(el); return; }
        /* already "<name>" or "<name>-xx": leave it */
        if (cur === base || (cur.indexOf(base + '-') === 0 && /^[a-z0-9]{2}$/.test(cur.slice(base.length + 1)) && isUsed(base, el))) return;
        next = freeToken(base, el);
        remember(el, cur, next);
        apply(el, next);
        refsRenamed(cur, next);
    }

    /* ZPP_FIELD_ID_LIVE: preview while typing (the ID itself is committed on change), and move old auto IDs
       "<name>-<6 chars>" to the layer name. The old ID is kept in el.fieldAliases by followName(). */
    Reg.previewElementToken = function(el, name) { return slug(name || el.label || el.type); };
    Reg.upgradeAutoToken = function(el) {
        if (!el || !isFormEl(el)) return;
        var m = AUTO_RE.exec(currentToken(el));
        if (!m || !/\d/.test(m[2])) return; /* a typed ID such as "order-number" is left alone */
        if (m[1] === slug(el.name) || /^[a-z]+(-\d+)?$/.test(m[1])) followName(el);
    };

    function wrapSettings() {
        var S = window.ZapPopPopBuilderSettings;
        if (!S || S._fieldIdFollow || typeof S.getSettings !== 'function') return;
        S._fieldIdFollow = true;
        var orig = S.getSettings;
        S.getSettings = function() {
            var out = orig.apply(this, arguments) || {};
            return renames.length ? swapRefs($.extend(true, {}, out), renames) : out;
        };
    }

    Reg.ensureElementToken = function(el) { ensureCore(el, false); };

    /* Pre-save gate: every layer on every canvas. */
    Reg.ensureAllTokensUnique = function() {
        var all = allElements();
        for (var i = 0; i < all.length; i++) Reg.ensureElementToken(all[i], false);
    };

    function bind() {

        $(document).off('input.wpTok change.wpTok', '#prop-layer-name, #prop-element-name')
            .on('input.wpTok change.wpTok', '#prop-layer-name, #prop-element-name', function() {
                var el = Reg.resolveElement ? Reg.resolveElement() : null;
                if (!el) return;
                el.name = $(this).val();
            });

        var editing = null, typedFrom = '';
        $(document).off('focusin.wpTokName', '#prop-layer-name, #prop-element-name')
            .on('focusin.wpTokName', '#prop-layer-name, #prop-element-name', function() {
                editing = Reg.resolveElement ? Reg.resolveElement() : null;
            });
        $(document).off('change.wpTokName', '#prop-layer-name, #prop-element-name')
            .on('change.wpTokName', '#prop-layer-name, #prop-element-name', function() {
                var el = editing || (Reg.resolveElement ? Reg.resolveElement() : null);
                if (!el) return;
                el.name = $(this).val();
                followName(el);
            });
        $(document).off('focusin.wpTokName', '#prop-field-name')
            .on('focusin.wpTokName', '#prop-field-name', function() { typedFrom = $(this).val(); });
        $(document).off('change.wpTokName', '#prop-field-name')
            .on('change.wpTokName', '#prop-field-name', function() {
                var el = Reg.resolveElement ? Reg.resolveElement() : null;
                if (el && typedFrom && currentToken(el) !== typedFrom) {
                    remember(el, typedFrom, currentToken(el));
                    refsRenamed(typedFrom, currentToken(el));
                }
                typedFrom = currentToken(el || {});
            });

        /* Manual edits: sanitize + duplicate check on commit */
        $(document).off('change.wpTok', '#prop-field-name').on('change.wpTok', '#prop-field-name', function() {
            var el = Reg.resolveElement ? Reg.resolveElement() : null;
            if (!el) return;
            var v = $.trim($(this).val() || '').replace(/[^A-Za-z0-9_-]/g, '');
            if (!v) { el.fieldName = el.fieldId = el.token = ''; }
            else { apply(el, v); }
            Reg.ensureElementToken(el, false);
        });

        /* Inline rename in layers panel / selection: after model update */
        $(document).off('blur.wpTok keydown.wpTok', '.zappoppop-layer-rename-input')
            .on('blur.wpTok', '.zappoppop-layer-rename-input', function() {
                setTimeout(function() {
                    allElements().forEach(function(el) {
                        if (el.id in namesBefore && el.name !== namesBefore[el.id]) followName(el);
                    });
                }, 30);
            });

        var namesBefore = {};
        $(document).off('focusin.wpTok', '.zappoppop-layer-rename-input')
            .on('focusin.wpTok', '.zappoppop-layer-rename-input', function() {
                namesBefore = {};
                allElements().forEach(function(el) { namesBefore[el.id] = el.name; });
            });

        /* Pre-save: capture phase so it runs before the save handlers */
        document.addEventListener('click', function(e) {
            var t = e.target;
            if (!t || !t.closest) return;
            if (t.closest('#zappoppop-save-btn, #zappoppop-btn-save, .zappoppop-save-popup, [data-action="save"], button[id*="save"]')) {
                try {
                    if (typeof Reg.flushElementFromDOM === 'function') Reg.flushElementFromDOM();
                    Reg.ensureAllTokensUnique();
                } catch (err) { /* never block save */ }
            }
        }, true);

        /* Selecting a layer with an empty token: generate immediately */
        $(document).off('click.wpTok', '.zappoppop-canvas-element, .zappoppop-layer-item')
            .on('click.wpTok', '.zappoppop-canvas-element, .zappoppop-layer-item', function() {
                setTimeout(function() {
                    var el = Reg.resolveElement ? Reg.resolveElement() : null;
                    if (el && !currentToken(el)) Reg.ensureElementToken(el, false);
                }, 60);
            });
    }

    $(function() { bind(); setTimeout(wrapSettings, 0); });
})(window, jQuery);
