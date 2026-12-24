/* Autopotamus: Inspector DOM <-> settings.autopotamus. ES5 only (Chrome, Safari, Firefox, Edge). */
(function($) {
    'use strict';
    var S = window.ZapPopPopBuilderSettings;
    if (!S || S._apotWrapped) return;
    S._apotWrapped = true;

    var D = window.zappoppopAutopotamus || { active: false, lists: [], types: [], matchUrl: '', i18n: {} };
    var current = { enable: false, lists: [], consent_field: '' };

    function isTrue(v) { return v === true || v === 1 || v === '1' || v === 'true'; }

    function checkboxes() {
        var out = [], seen = {};
        var core = window.ZapPopPopBuilderCore;
        if (core && core.state && core.state.canvases) {
            Object.keys(core.state.canvases).forEach(function(c) {
                (core.state.canvases[c] || []).forEach(function(el) {
                    var t = el && String(el.type || '').toLowerCase();
                    if (t !== 'checkbox' && t !== 'checkboxes') return;
                    var key = String(el.fieldName || el.token || t).toLowerCase().replace(/[^a-z0-9_\-]/g, '');
                    if (!key || seen[key]) return;
                    seen[key] = true;
                    var text = String(el.optionsList || el.checkboxLabel || el.name || key).split(/[\r\n]+/)[0];
                    out.push([key, text.length > 50 ? text.slice(0, 50) + '...' : text]);
                });
            });
        }
        return out;
    }

    function fillConsent() {
        var $s = $('#set-apot-consent');
        if (!$s.length) return;
        var found = false;
        $s.empty().append($('<option></option>').val('').text(D.i18n.none || 'None'));
        $.each(checkboxes(), function(i, o) {
            if (o[0] === current.consent_field) found = true;
            $s.append($('<option></option>').val(o[0]).text(o[1]));
        });
        if (current.consent_field && !found) {
            $s.append($('<option></option>').val(current.consent_field).text(current.consent_field));
        }
        $s.val(current.consent_field);
    }

    function fillLists() {
        var $box = $('.zappoppop-apot-lists').empty();
        if (!D.lists.length) {
            $box.append($('<p class="description"></p>').text(D.i18n.noLists || ''));
            return;
        }
        $.each(D.lists, function(i, l) {
            var id = 'set-apot-list-' + l.id;
            var $in = $('<input type="checkbox" class="zappoppop-apot-list">').attr({ id: id, value: l.id })
                .prop('checked', current.lists.indexOf(Number(l.id)) !== -1);
            var $sw = $('<label class="zappoppop-toggle-switch"></label>').append($in, '<span class="zappoppop-toggle-slider"></span>');
            $box.append($('<div class="zappoppop-apot-row"></div>').append($sw, $('<label></label>').attr('for', id).text(l.name)));
        });
    }

    function render() {
        $('.zappoppop-apot-inactive').toggle(!D.active);
        $('.zappoppop-apot-body').toggle(!!D.active);
        $('#set-apot-enable').prop('checked', current.enable);
        fillLists();
        fillConsent();
    }

    /* Read the controls back; lists stay as saved while Autopotamus is away, so nothing is lost. */
    function read() {
        if (!D.active || !$('#set-apot-enable').length) return current;
        current.enable = $('#set-apot-enable').is(':checked');
        if (D.lists.length) {
            current.lists = $('.zappoppop-apot-list:checked').map(function() { return Number(this.value); }).get();
        }
        current.consent_field = $('#set-apot-consent').val() || '';
        return current;
    }

    var origGet = S.getSettings, origSet = S.setSettings;

    S.getSettings = function() {
        var out = origGet.apply(this, arguments) || {};
        var c = read();
        out.autopotamus = { enable: c.enable, lists: c.lists.slice(), consent_field: c.consent_field };
        return out;
    };

    S.setSettings = function(settings) {
        var r = origSet.apply(this, arguments);
        var d = (settings && settings.autopotamus) || {};
        current = {
            enable: isTrue(d.enable),
            lists: $.map(d.lists || [], function(v) { return Number(v); }),
            consent_field: d.consent_field || ''
        };
        render();
        return r;
    };

    $(document)
        .on('change.zppApot', '.zappoppop-apot-root input, .zappoppop-apot-root select', read)
        .on('click.zppApot', '.zappoppop-acc-item[data-html-module="acc-autopotamus"] > .zappoppop-acc-header', function() { read(); fillConsent(); })
        .on('click.zppApot', '.zappoppop-apot-match', function(e) {
            e.preventDefault();
            var io = window.ZapPopPopBuilderIO;
            var uid = io && io.getUid ? io.getUid() : '';
            if (!uid || !D.matchUrl) { window.alert(D.i18n.save || ''); return; }
            window.open(D.matchUrl + '&uid=' + encodeURIComponent(uid), '_blank');
        });

    $(render);
})(jQuery);
