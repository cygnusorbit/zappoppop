/* ZAPPOPPOP_DISPLAY_SCOPE: search-and-pick list of pages / posts (chips + live search).
 * Used by the Display Triggers "Show On" control in the builder and by Settings > Performance.
 * ZapPopPopPagePicker.mount($el, { ids: [], name: 'settings[x]' (optional hidden inputs name[]), onChange: fn }) -> { get(), set(ids) }
 * ES5 only (Chrome, Safari, Firefox, Edge). */
(function ($) {
    'use strict';
    var V = window.zappoppop_picker_vars || {};
    var T = V.i18n || {};
    var cache = {};

    function t(k, f) { return T[k] || f; }

    function request(data, done) {
        $.ajax({ url: V.ajax_url, type: 'POST', dataType: 'json', data: $.extend({ action: 'zappoppop_display_targets', nonce: V.nonce }, data) })
            .done(function (r) { done(r && r.success && r.data && r.data.items ? r.data.items : []); })
            .fail(function () { done([]); });
    }

    function clean(ids) {
        var out = [], seen = {};
        $.each($.isArray(ids) ? ids : [], function (i, v) {
            v = parseInt(v, 10);
            if (v > 0 && !seen[v] && out.length < 200) { seen[v] = true; out.push(v); }
        });
        return out;
    }

    function mount($el, opts) {
        opts = opts || {};
        var ids = clean(opts.ids);
        var $root = $('<div class="zpp-pick"></div>').appendTo($el.empty());
        var $chips = $('<ul class="zpp-pick-chips"></ul>').appendTo($root);
        var $hidden = $('<span class="zpp-pick-hidden"></span>').appendTo($root);
        var $input = $('<input type="search" class="zpp-pick-search" autocomplete="off" spellcheck="false">').attr('placeholder', t('search', 'Search pages and posts…')).appendTo($root);
        var $list = $('<ul class="zpp-pick-results" role="listbox" hidden></ul>').appendTo($root);
        var timer = 0, seq = 0;

        function changed() {
            if (opts.name) {
                $hidden.empty();
                $.each(ids, function (i, id) { $('<input type="hidden">').attr('name', opts.name + '[]').val(id).appendTo($hidden); });
            }
            if (typeof opts.onChange === 'function') { opts.onChange(ids.slice()); }
        }

        function drawChips() {
            $chips.empty();
            $.each(ids, function (i, id) {
                var c = cache[id];
                var $li = $('<li class="zpp-pick-chip"></li>').attr('data-id', id);
                $('<span class="zpp-pick-chip-t"></span>').text(c ? c.title : ('#' + id)).appendTo($li);
                if (c && c.type) { $('<small></small>').text(c.type).appendTo($li); }
                $('<button type="button" class="zpp-pick-x"></button>').attr('aria-label', t('remove', 'Remove')).html('&times;').appendTo($li);
                $chips.append($li);
            });
            $chips.prop('hidden', !ids.length);
        }

        function resolve() {
            var need = $.grep(ids, function (id) { return !cache[id]; });
            if (!need.length) { drawChips(); return; }
            drawChips();
            request({ ids: need.join(',') }, function (items) {
                $.each(items, function (i, it) { cache[it.id] = it; });
                drawChips();
            });
        }

        function showResults(items) {
            $list.empty();
            var shown = 0;
            $.each(items, function (i, it) {
                cache[it.id] = it;
                if ($.inArray(it.id, ids) !== -1) { return; }
                shown++;
                var $b = $('<button type="button" class="zpp-pick-opt" role="option"></button>').attr('data-id', it.id);
                $('<span></span>').text(it.title).appendTo($b);
                $('<small></small>').text(it.type).appendTo($b);
                $('<li></li>').append($b).appendTo($list);
            });
            if (!shown) { $('<li class="zpp-pick-none"></li>').text(t('none', 'No pages or posts found.')).appendTo($list); }
            $list.prop('hidden', false);
        }

        function search() {
            var n = ++seq;
            request({ q: $.trim($input.val()) }, function (items) { if (n === seq) { showResults(items); } });
        }

        $input.on('focus input', function () { clearTimeout(timer); timer = setTimeout(search, 220); });
        $input.on('keydown', function (e) { if (e.which === 13) { e.preventDefault(); } if (e.which === 27) { $list.prop('hidden', true); } });
        $root.on('click', '.zpp-pick-opt', function () {
            var id = parseInt($(this).attr('data-id'), 10);
            if (id > 0 && $.inArray(id, ids) === -1 && ids.length < 200) { ids.push(id); resolve(); changed(); }
            $(this).closest('li').remove();
            if (!$list.children().length) { $list.prop('hidden', true); }
            $input.trigger('focus');
        });
        $chips.on('click', '.zpp-pick-x', function () {
            var id = parseInt($(this).closest('li').attr('data-id'), 10);
            ids = $.grep(ids, function (v) { return v !== id; });
            drawChips();
            changed();
        });
        $(document).on('mousedown.zppPick', function (e) { if (!$(e.target).closest($root).length) { $list.prop('hidden', true); } });

        resolve();
        if (opts.name) { changed(); }
        return {
            get: function () { return ids.slice(); },
            set: function (next) { ids = clean(next); resolve(); if (opts.name) { changed(); } }
        };
    }

    window.ZapPopPopPagePicker = { mount: mount };
})(jQuery);
