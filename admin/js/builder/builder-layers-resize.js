/* ZPP_LAYERS_RESIZE: drag the bottom edge of the Builder Layers Panel to change its height (mouse / touch / pen / keyboard). */
(function (window, $) {
    'use strict';
    var KEY = 'zappoppop_layers_list_h', MIN = 96, STEP = 16, drag = null, resizeTimer = 0;

    function $panel() { return $('#zappoppop-floating-layers-panel'); }
    function $list() { return $('#zappoppop-layers-list'); }

    function maxHeight() {
        var ws = $('#zappoppop-builder-workspace, .zappoppop-builder-workspace').first(), l = $list()[0];
        if (!ws.length || !l) { return 640; }
        return Math.max(MIN, Math.floor(ws[0].getBoundingClientRect().bottom - l.getBoundingClientRect().top - 12));
    }
    function store(h) { try { if (h) { window.localStorage.setItem(KEY, String(h)); } else { window.localStorage.removeItem(KEY); } } catch (e) {} }
    function stored() { try { var v = parseInt(window.localStorage.getItem(KEY), 10); return v > 0 ? v : 0; } catch (e) { return 0; } }

    function apply(h) {
        h = Math.max(MIN, Math.min(maxHeight(), Math.round(h)));
        $panel().css('max-height', 'none');
        $list().css({ height: h + 'px', 'max-height': h + 'px', flex: '0 0 auto' });
        return h;
    }
    function reset() {
        $panel().css('max-height', '');
        $list().css({ height: '', 'max-height': '', flex: '' });
        store(0);
    }
    function currentHeight() { var l = $list()[0]; return l ? l.getBoundingClientRect().height : 0; }

    function end() {
        if (!drag) { return; }
        drag = null;
        $('body').removeClass('zpp-lp-resizing');
        $('#zappoppop-layers-resize').removeClass('is-active');
        store(Math.round(currentHeight()));
    }

    $(document)
        .on('pointerdown.zppLpResize', '#zappoppop-layers-resize', function (e) {
            var oe = e.originalEvent || e;
            if (oe.pointerType === 'mouse' && oe.button !== 0) { return; }
            e.preventDefault(); e.stopPropagation();
            drag = { y: oe.clientY, h: currentHeight() };
            try { this.setPointerCapture(oe.pointerId); } catch (x) {}
            $('body').addClass('zpp-lp-resizing');
            $(this).addClass('is-active');
        })
        .on('pointermove.zppLpResize', function (e) {
            if (!drag) { return; }
            var oe = e.originalEvent || e;
            apply(drag.h + (oe.clientY - drag.y));
        })
        .on('pointerup.zppLpResize pointercancel.zppLpResize', end)
        .on('dblclick.zppLpResize', '#zappoppop-layers-resize', function (e) { e.preventDefault(); reset(); })
        .on('keydown.zppLpResize', '#zappoppop-layers-resize', function (e) {
            var k = e.which, d = e.shiftKey ? STEP * 3 : STEP;
            if (k !== 38 && k !== 40) { return; }
            e.preventDefault(); e.stopPropagation();
            store(apply(currentHeight() + (k === 40 ? d : -d)));
        });

    $(function () {
        var h = stored();
        if (h) { setTimeout(function () { apply(h); }, 120); }
        $(window).on('resize.zppLpResize', function () {
            window.clearTimeout(resizeTimer);
            resizeTimer = window.setTimeout(function () { if (stored()) { apply(Math.min(stored(), maxHeight())); } }, 150);
        });
    });
})(window, jQuery);
