/* ZPP_SUBS_POPUP_DD: searchable popup dropdown on the Submissions page. Chrome/Safari/Firefox/Edge safe (ES5). */
(function(window, $) {
    'use strict';
    window.ZapPopPopSubmissions = window.ZapPopPopSubmissions || {};

    var Dropdown = {
        init: function() {
            var $dd = $('#zappoppop-subs-popup-dd');
            if (!$dd.length) { return; }
            var $btn = $dd.find('.zappoppop-popup-dd-btn');
            var $q = $dd.find('.zappoppop-popup-dd-search input');
            var $items = $dd.find('.zappoppop-popup-dd-item');

            function visible() { return $items.not('.is-hidden'); }
            function highlight($li) {
                $items.removeClass('is-hl');
                if ($li && $li.length) {
                    $li.addClass('is-hl');
                    var list = $li.parent()[0], el = $li[0];
                    if (el.offsetTop < list.scrollTop) { list.scrollTop = el.offsetTop; }
                    else if (el.offsetTop + el.offsetHeight > list.scrollTop + list.clientHeight) { list.scrollTop = el.offsetTop + el.offsetHeight - list.clientHeight; }
                }
            }
            function open() {
                $dd.addClass('is-open');
                $btn.attr('aria-expanded', 'true');
                $q.val('');
                filter('');
                highlight($items.filter('.is-active').first());
                window.setTimeout(function() { $q.trigger('focus'); }, 0);
            }
            function close(refocus) {
                $dd.removeClass('is-open');
                $btn.attr('aria-expanded', 'false');
                if (refocus) { $btn.trigger('focus'); }
            }
            function filter(term) {
                term = $.trim(term || '').toLowerCase();
                $items.each(function() {
                    var hit = !term || ($(this).attr('data-name') || '').indexOf(term) !== -1;
                    $(this).toggleClass('is-hidden', !hit);
                });
                $dd.toggleClass('is-empty', visible().length === 0);
                if (term) { highlight(visible().first()); }
            }

            $btn.on('click', function(e) {
                e.preventDefault();
                if ($dd.hasClass('is-open')) { close(false); } else { open(); }
            });
            $btn.on('keydown', function(e) {
                if (e.which === 40 || e.which === 38) { e.preventDefault(); if (!$dd.hasClass('is-open')) { open(); } }
            });
            $q.on('input keyup search', function(e) {
                if (e.which === 38 || e.which === 40 || e.which === 13 || e.which === 27) { return; }
                filter($q.val());
            });
            $q.on('keydown', function(e) {
                var $v = visible(), $cur = $v.filter('.is-hl'), i = $v.index($cur);
                if (e.which === 40) { e.preventDefault(); highlight($v.eq(Math.min(i + 1, $v.length - 1))); }
                else if (e.which === 38) { e.preventDefault(); highlight($v.eq(Math.max(i - 1, 0))); }
                else if (e.which === 13) {
                    e.preventDefault();
                    var $t = $cur.length ? $cur : $v.first();
                    var href = $t.find('a').attr('href');
                    if (href) { window.location.href = href; }
                }
                else if (e.which === 27) { e.preventDefault(); e.stopPropagation(); close(true); }
                else if (e.which === 9) { close(false); }
            });
            $dd.on('mouseenter', '.zappoppop-popup-dd-item', function() { highlight($(this)); });
            $(document).on('mousedown touchstart', function(e) {
                if ($dd.hasClass('is-open') && !$(e.target).closest($dd).length) { close(false); }
            });
        }
    };

    window.ZapPopPopSubmissions.PopupDropdown = Dropdown;
    $(function() { Dropdown.init(); });
})(window, jQuery);
