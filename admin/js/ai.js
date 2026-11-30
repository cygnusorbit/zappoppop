/* ZapPopPop > AI & MCP page */
(function ($) {
    'use strict';
    var C = window.zappoppopAi || {};
    var T = C.i18n || {};

    function esc(s) { return $('<div>').text(String(s)).html(); }

    function copyText(text, $btn) {
        var done = function () {
            if (!$btn || !$btn.length) { return; }
            var old = $btn.data('label') || $btn.text();
            $btn.data('label', old).text(T.copied || 'Copied');
            window.setTimeout(function () { $btn.text(old); }, 1400);
        };
        var fallback = function () {
            var ta = document.createElement('textarea');
            ta.value = text; ta.setAttribute('readonly', ''); ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select();
            var ok = false;
            try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
            document.body.removeChild(ta);
            if (ok) { done(); } else { window.alert(T.copyfail || 'Copy failed.'); }
        };
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(done, fallback);
        } else { fallback(); }
    }

    $(document).on('click', '[data-zpp-copy]', function () {
        var $b = $(this);
        copyText($($b.attr('data-zpp-copy')).text(), $b);
    });

    $(document).on('click', '.zpp-ai-tab', function () {
        var k = $(this).attr('data-zpp-ai-tab');
        $('.zpp-ai-tab').removeClass('is-active'); $(this).addClass('is-active');
        $('.zpp-ai-pane').removeClass('is-active').filter('[data-zpp-ai-pane="' + k + '"]').addClass('is-active');
    });

    $('#zpp-ai-copy-brief').on('click', function () { copyText(C.guide || '', $(this)); });
    $('#zpp-ai-load-example').on('click', function () { $('#zpp-ai-spec').val(C.example || ''); });

    $('#zpp-ai-enable').on('change', function () {
        var on = $(this).is(':checked') ? 1 : 0, $cb = $(this);
        $.post(C.ajax_url, { action: 'zappoppop_ai_toggle', nonce: C.nonce, enabled: on }).done(function (r) {
            if (!r || !r.success) { $cb.prop('checked', !on); window.alert(T.error); return; }
            $('#zpp-ai-pill').toggleClass('is-on', !!on).toggleClass('is-off', !on).text(on ? 'Active' : 'Off');
            $('#zpp-ai-status').text(on ? 'Active' : 'Off');
        }).fail(function () { $cb.prop('checked', !on); window.alert(T.error); });
    });

    function run(mode) {
        var spec = $.trim($('#zpp-ai-spec').val()), $r = $('#zpp-ai-result');
        if (!spec) { $r.attr('class', 'zpp-ai-result is-error').text(T.empty); return; }
        $r.attr('class', 'zpp-ai-result').text('…');
        $.post(C.ajax_url, { action: 'zappoppop_ai_spec', nonce: C.nonce, mode: mode, spec: spec }).done(function (res) {
            var d = res && res.data ? res.data : {}, html = '';
            if (!res || !res.success) {
                html = '<strong>' + esc(d.message || T.error) + '</strong>';
                $r.attr('class', 'zpp-ai-result is-error').html(html);
                return;
            }
            html = '<strong>' + esc(mode === 'create' ? T.created : T.valid) + '</strong>';
            if (d.warnings && d.warnings.length) {
                html += '<div class="zpp-ai-warn"><span>' + esc(T.warnings) + '</span><ul>';
                $.each(d.warnings, function (i, w) { html += '<li>' + esc(w) + '</li>'; });
                html += '</ul></div>';
            }
            if (d.edit_url) { html += '<p><a class="button button-primary" href="' + esc(d.edit_url) + '">' + esc(T.open) + '</a></p>'; }
            $r.attr('class', 'zpp-ai-result ' + (d.warnings && d.warnings.length ? 'is-warn' : 'is-ok')).html(html);
        }).fail(function () { $r.attr('class', 'zpp-ai-result is-error').text(T.error); });
    }

    $('#zpp-ai-validate').on('click', function () { run('validate'); });
    $('#zpp-ai-create').on('click', function () { run('create'); });
})(jQuery);

/* ---- AI platform & API key card ---- */
(function ($) {
    'use strict';
    var C = window.zappoppopAi || {}, P = C.providers || {}, T = C.i18n || {};
    if (!$('#zpp-ai-platform').length) { return; }

    function optLabel(p, id, label) { /* ZPP_AI_PRICES */
        var pr = (p.prices || {})[id], t = label;
        if (pr) { t += ' - $' + Number(pr[0]).toFixed(2) + ' / $' + Number(pr[1]).toFixed(2); }
        if (p.recommended && p.recommended === id) { t += ' (' + (T.recommended || 'Recommended') + ')'; }
        return t;
    }
    function updateCost() {
        var p = P[$('#zpp-ai-provider').val()] || {}, id = $('#zpp-ai-model').val(), pr = (p.prices || {})[id], $c = $('#zpp-ai-cost');
        if (p.custom || !pr) { $c.prop('hidden', true); return; }
        var cost = (Number(pr[0]) * 4000 + Number(pr[1]) * 2000) / 1e6;
        $('#zpp-ai-cost-text').text((T.estCost || 'About %s per popup (rough estimate: ~4,000 tokens in, ~2,000 out).').replace('%s', cost < 0.001 ? '< $0.001' : '$' + cost.toFixed(3)));
        $('#zpp-ai-cost-note').text((p.notes || {})[id] || '');
        $('#zpp-ai-pricing').prop('hidden', !p.pricing); if (p.pricing) { $('#zpp-ai-pricing').attr('href', p.pricing); }
        $c.prop('hidden', false);
    }
    function fillModels(slug) {
        var p = P[slug] || { models: {}, custom: false }, $m = $('#zpp-ai-model'), cur = $m.data('cur') || $m.val();
        $m.empty();
        $.each(p.models || {}, function (id, label) { $m.append($('<option>').val(id).text(optLabel(p, id, label))); });
        if (cur && $m.find('option[value="' + String(cur).replace(/"/g, '') + '"]').length) { $m.val(cur); }
        $m.prop('hidden', !!p.custom); $('#zpp-ai-model-text').prop('hidden', !p.custom);
        $('.zpp-ai-custom').prop('hidden', !p.custom);
        var $d = $('#zpp-ai-docs'); $d.prop('hidden', !p.docs); if (p.docs) { $d.attr('href', p.docs); }
        var ks = $('#zpp-ai-keystate');
        ks.contents().first().replaceWith(document.createTextNode(p.has_key ? (T.keyEnding || 'A key ending in %s is saved.').replace('%s', p.last4) + ' ' : (T.noKey || 'No key saved yet.') + ' '));
        $('#zpp-ai-clearkey').prop('hidden', !p.has_key);
        $('#zpp-ai-key').val('').attr('placeholder', p.has_key ? '•••• •••• ' + p.last4 : (T.pasteKey || 'Paste your API key'));
        updateCost();
    }
    $('#zpp-ai-model').data('cur', $('#zpp-ai-model').val());
    $('#zpp-ai-model').on('change', updateCost);
    updateCost();
    $('#zpp-ai-provider').on('change', function () { $('#zpp-ai-model').data('cur', ''); fillModels($(this).val()); });

    function save(clear) {
        var slug = $('#zpp-ai-provider').val(), p = P[slug] || {}, $msg = $('#zpp-ai-platform-msg');
        $msg.attr('class', '').text('…');
        $.post(C.ajax_url, {
            action: 'zappoppop_ai_platform_save', nonce: C.nonce, provider: slug,
            model: p.custom ? $('#zpp-ai-model-text').val() : $('#zpp-ai-model').val(),
            base_url: $('#zpp-ai-base').val(), local: $('#zpp-ai-local').is(':checked') ? 1 : 0,
            max_tokens: $('#zpp-ai-maxtokens').val(), hourly_limit: $('#zpp-ai-hourly').val(),
            key: clear ? '' : $('#zpp-ai-key').val(), clear_key: clear ? 1 : 0
        }).done(function (r) {
            if (!r || !r.success) { $msg.attr('class', 'is-error').text((r && r.data && r.data.message) || T.error); return; }
            var d = r.data || {};
            if (P[slug]) { P[slug].has_key = !!d.has_key; P[slug].last4 = d.last4 || ''; }
            fillModels(slug);
            $msg.attr('class', 'is-ok').text(T.saved || 'Saved.');
        }).fail(function () { $msg.attr('class', 'is-error').text(T.error); });
    }
    $('#zpp-ai-platform-save').on('click', function () { save(false); });
    $('#zpp-ai-clearkey').on('click', function () { save(true); });
})(jQuery);

/* ---- AI client dropdown ---- */
(function ($) {
    'use strict';
    var $s = $('#zpp-ai-client');
    if (!$s.length) { return; }
    function show(k) { $('.zpp-ai-pane').removeClass('is-active').filter('[data-zpp-ai-pane="' + String(k).replace(/"/g, '') + '"]').addClass('is-active'); }
    try {
        var saved = window.localStorage.getItem('zppAiClient');
        if (saved && $s.find('option[value="' + String(saved).replace(/"/g, '') + '"]').length) { $s.val(saved); }
    } catch (e) { /* storage unavailable: first client stays selected */ }
    show($s.val());
    $s.on('change', function () {
        show($(this).val());
        try { window.localStorage.setItem('zppAiClient', $(this).val()); } catch (e) { /* ignore */ }
    });
})(jQuery);

/* ---- Page tabs (AI Platform | MCP | Paste a spec), deep-linkable with #platform, #mcp, #paste ---- */
(function ($) {
    'use strict';
    var $tabs = $('.zpp-ai-ptab');
    if (!$tabs.length) { return; }
    function clean(k) { return String(k || '').toLowerCase().replace(/[^a-z0-9_-]/g, ''); }
    function show(k, push) {
        k = clean(k);
        if (!k || !$tabs.filter('[data-zpp-ptab="' + k + '"]').length) { k = clean($tabs.first().attr('data-zpp-ptab')); }
        $tabs.each(function () {
            var on = $(this).attr('data-zpp-ptab') === k;
            $(this).toggleClass('is-active', on).attr('aria-selected', on ? 'true' : 'false');
        });
        $('.zpp-ai-ppane').each(function () { $(this).prop('hidden', $(this).attr('data-zpp-ppane') !== k); });
        if (push && window.history && window.history.replaceState) { try { window.history.replaceState(null, '', '#' + k); } catch (e) { /* ignore */ } }
    }
    $tabs.on('click', function () { show($(this).attr('data-zpp-ptab'), true); });
    $(window).on('hashchange', function () { show((window.location.hash || '').replace(/^#/, ''), false); });
    show((window.location.hash || '').replace(/^#/, ''), false);
})(jQuery);

/* ZPP_AI_GUIDE: MCP tab = tool list + method tabs (replaces the old client dropdown) */
(function ($) {
    'use strict';
    var $g = $('#zpp-ai-guide');
    if (!$g.length) { return; }
    function clean(k) { return String(k).replace(/[^a-z0-9_-]/gi, ''); }
    function selectTool(k, remember) {
        var $b;
        k = clean(k);
        $b = $g.find('.zpp-ai-tl-item[data-zpp-tool="' + k + '"]');
        if (!$b.length) { return; }
        $g.find('.zpp-ai-tl-item').removeClass('is-active').attr('aria-selected', 'false');
        $b.addClass('is-active').attr('aria-selected', 'true');
        $g.find('.zpp-ai-tpane').removeClass('is-active').filter('[data-zpp-tpane="' + k + '"]').addClass('is-active');
        if (remember) { try { window.localStorage.setItem('zppAiTool', k); } catch (e) { /* storage unavailable */ } }
    }
    $g.on('click', '.zpp-ai-tl-item', function () { selectTool($(this).attr('data-zpp-tool'), true); });
    $g.on('click', '.zpp-ai-mtab', function () {
        var $t = $(this), i = parseInt($t.attr('data-zpp-method'), 10), $pane = $t.closest('.zpp-ai-tpane');
        $pane.find('.zpp-ai-mtab').removeClass('is-active').attr('aria-selected', 'false');
        $t.addClass('is-active').attr('aria-selected', 'true');
        $pane.find('.zpp-ai-mpane').removeClass('is-active').filter('[data-zpp-mpane="' + (isNaN(i) ? 0 : i) + '"]').addClass('is-active');
    });
    try { selectTool(window.localStorage.getItem('zppAiTool') || '', false); } catch (e) { /* first tool stays selected */ }
})(jQuery);
