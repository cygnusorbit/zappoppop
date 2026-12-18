/**
 * ZapPopPop Divider element: builder stage markup, visual type picker and Inspector row logic.
 *
 * The markup mirrors includes/class-zappoppop-divider.php (visitor + Live Preview), so Edit Mode and Live Preview look the same.
 * The Inspector controls carry data-prop + .zappoppop-gp-bind, so the shared media binding, the pre-save flush and
 * "Save / Clear / Reset as Default" pick them up without extra wiring.
 */
(function (window, $) {
    'use strict';

    var DEFAULTS = {
        dividerStyle: 'solid', dividerColor: '#94a3b8', dividerColor2: '#3b82f6', dividerAccent: '#64748b',
        dividerWeight: 2, dividerOrientation: 'horizontal', dividerWidthPct: 100, dividerAlign: 'center',
        dividerRound: false, dividerGap: 12, dividerOrnament: 'diamond', dividerOrnamentSize: 16,
        dividerText: 'OR', dividerTextSize: 12
    };
    var GLYPHS = { diamond: '\u25C6', star: '\u2605', dot: '\u25CF', heart: '\u2665', flower: '\u2740', spark: '\u2726' };
    var BORDER_STYLES = ['dashed', 'dotted', 'double', 'groove', 'ridge'];
    var STYLE_KEYS = ['solid', 'dashed', 'dotted', 'double', 'groove', 'ridge', 'fade', 'gradient', 'dashdot', 'ornament', 'text'];

    function num(v, min, max, fb) {
        var n = parseFloat(v);
        if (isNaN(n)) { return fb; }
        return Math.max(min, Math.min(max, Math.round(n)));
    }
    function color(v, fb) {
        v = $.trim(v === undefined || v === null ? '' : String(v));
        return (v !== '' && /^(#[0-9a-f]{3,8}|[a-z]{3,30}|(rgba?|hsla?)\([0-9\s.,%\/-]+\))$/i.test(v)) ? v : fb;
    }
    function flag(v) { return v === true || v === 'true' || v === 1 || v === '1' || v === 'on'; }
    function esc(s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }

    function props(el) {
        el = el || {};
        var style = STYLE_KEYS.indexOf(el.dividerStyle) !== -1 ? el.dividerStyle : DEFAULTS.dividerStyle;
        var weight = num(el.dividerWeight !== undefined ? el.dividerWeight : el.dividerThickness, 1, 30, DEFAULTS.dividerWeight);
        if (['double', 'groove', 'ridge'].indexOf(style) !== -1 && weight < 3) { weight = 3; }
        var accent = color(el.dividerAccent, DEFAULTS.dividerAccent);
        return {
            style: style,
            color: color(el.dividerColor, DEFAULTS.dividerColor),
            color2: color(el.dividerColor2, DEFAULTS.dividerColor2),
            accent: accent,
            weight: weight,
            vert: el.dividerOrientation === 'vertical',
            pct: num(el.dividerWidthPct, 10, 100, DEFAULTS.dividerWidthPct),
            align: ['left', 'center', 'right'].indexOf(el.dividerAlign) !== -1 ? el.dividerAlign : 'center',
            round: flag(el.dividerRound),
            gap: num(el.dividerGap, 0, 60, DEFAULTS.dividerGap),
            glyph: GLYPHS[el.dividerOrnament] || GLYPHS.diamond,
            ornSize: num(el.dividerOrnamentSize, 8, 64, DEFAULTS.dividerOrnamentSize),
            text: el.dividerText !== undefined && el.dividerText !== null ? String(el.dividerText) : DEFAULTS.dividerText,
            txtSize: num(el.dividerTextSize, 8, 48, DEFAULTS.dividerTextSize)
        };
    }

    function html(el) {
        var p = props(el);
        var just = p.align === 'left' ? 'flex-start' : (p.align === 'right' ? 'flex-end' : 'center');
        var dir = p.vert ? '180deg' : '90deg';
        var rad = p.round ? 'border-radius:999px;' : '';
        var outer = 'width:100%;height:100%;display:flex;box-sizing:border-box;pointer-events:none;' +
            (p.vert ? 'flex-direction:column;align-items:center;justify-content:' + just + ';' : 'align-items:center;justify-content:' + just + ';');
        var line;

        if (p.style === 'ornament' || p.style === 'text') {
            var len = p.vert ? 'height:' + p.pct + '%;' : 'width:' + p.pct + '%;';
            var row = 'display:flex;align-items:center;gap:' + p.gap + 'px;' + (p.vert ? 'flex-direction:column;' : '') + len + 'box-sizing:border-box;';
            var bar = 'flex:1 1 0;min-' + (p.vert ? 'height' : 'width') + ':0;' + (p.vert ? 'width:' : 'height:') + p.weight + 'px;background-color:' + p.color + ';' + rad;
            var mid = p.style === 'ornament'
                ? '<span style="flex:0 0 auto;line-height:1;font-size:' + p.ornSize + 'px;color:' + p.accent + ';">' + esc(p.glyph) + '</span>'
                : '<span style="flex:0 0 auto;line-height:1.2;font-size:' + p.txtSize + 'px;font-weight:600;letter-spacing:2px;white-space:nowrap;color:' + p.accent + ';">' + esc(p.text) + '</span>';
            return '<div class="zappoppop-divider zappoppop-divider-' + p.style + '" style="' + outer + '"><div style="' + row + '">' +
                '<span class="zappoppop-divider-line" style="' + bar + '"></span>' + mid + '<span class="zappoppop-divider-line" style="' + bar + '"></span></div></div>';
        }

        line = (p.vert ? 'height:' + p.pct + '%;width:' + p.weight + 'px;' : 'width:' + p.pct + '%;height:' + p.weight + 'px;') + 'flex:0 0 auto;box-sizing:border-box;' + rad;
        var side = p.vert ? 'border-left' : 'border-top';
        var borderBox = 'width:' + (p.vert ? '0' : p.pct + '%') + ';height:' + (p.vert ? p.pct + '%' : '0') + ';';
        if (p.style === 'fade') {
            line += 'background:linear-gradient(' + dir + ',transparent,' + p.color + ' 50%,transparent);';
        } else if (p.style === 'gradient') {
            line += 'background:linear-gradient(' + dir + ',' + p.color + ',' + p.color2 + ');';
        } else if (p.style === 'dashdot') {
            var c = p.color;
            line += 'background-image:linear-gradient(' + dir + ',' + c + ' 0,' + c + ' 10px,transparent 10px,transparent 15px,' + c + ' 15px,' + c + ' 19px,transparent 19px,transparent 24px);' +
                'background-repeat:' + (p.vert ? 'repeat-y' : 'repeat-x') + ';background-size:' + (p.vert ? '100% 24px' : '24px 100%') + ';';
        } else if (p.style === 'solid' && p.round) {
            line += 'background-color:' + p.color + ';';
        } else {
            line += side + ':' + p.weight + 'px ' + p.style + ' ' + p.color + ';' + borderBox;
        }
        return '<div class="zappoppop-divider zappoppop-divider-' + p.style + '" style="' + outer + '"><div class="zappoppop-divider-line" style="' + line + '"></div></div>';
    }

    window.ZapPopPopDivider = { html: html, props: props, defaults: DEFAULTS };

    /* ---- Inspector ---- */
    function syncRows(el) {
        var $panel = $('#panel-elem-divider');
        if (!$panel.length) { return; }
        var style = $('#prop-divider-style').val() || (el && el.dividerStyle) || DEFAULTS.dividerStyle;
        var deco = (style === 'ornament' || style === 'text');
        $('#prop-divider-color2-wrap').toggle(style === 'gradient');
        $('#prop-divider-round-wrap').toggle(BORDER_STYLES.indexOf(style) === -1);
        $('#prop-divider-deco-wrap').toggle(deco);
        $('#prop-divider-ornament-wrap').toggle(style === 'ornament');
        $('#prop-divider-text-wrap').toggle(style === 'text');
        $panel.find('#prop-divider-style-grid .zpp-div-tile').each(function () {
            var on = $(this).attr('data-divider-style') === style;
            $(this).css({ 'border-color': on ? '#38bdf8' : '#1e293b', 'background': on ? '#0b2540' : '#090d16' }).attr('aria-pressed', on ? 'true' : 'false');
        });
    }

    function buildPicker() {
        var $grid = $('#prop-divider-style-grid');
        if (!$grid.length || $grid.children().length) { return; }
        $('#prop-divider-style option').each(function () {
            var key = this.value;
            var sample = html({
                dividerStyle: key, dividerColor: '#94a3b8', dividerColor2: '#38bdf8', dividerAccent: '#94a3b8',
                dividerWeight: 2, dividerGap: 6, dividerOrnamentSize: 10, dividerTextSize: 9, dividerText: 'OR', dividerRound: false
            });
            $('<button type="button" class="zpp-div-tile" />')
                .attr({ 'data-divider-style': key, 'aria-pressed': 'false', title: $(this).text() })
                .css({ display: 'flex', flexDirection: 'column', gap: '4px', padding: '6px', border: '1px solid #1e293b', borderRadius: '6px', background: '#090d16', color: '#94a3b8', cursor: 'pointer', textAlign: 'left', minWidth: 0 })
                .append($('<span style="display:block;height:18px;"/>').html(sample))
                .append($('<span style="font-size:10px;font-weight:700;line-height:1.2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"/>').text($(this).text()))
                .appendTo($grid);
        });
    }

    function hydrate(el) {
        buildPicker();
        /* a control whose key the layer lacks shows the built-in default, never the previous layer's value */
        $('#panel-elem-divider .zappoppop-gp-bind').each(function () {
            var $i = $(this), k = $i.data('prop');
            if (!k || !DEFAULTS.hasOwnProperty(k) || (el && el[k] !== undefined)) { return; }
            if ($i.is(':checkbox')) { $i.prop('checked', !!DEFAULTS[k]); } else { $i.val(DEFAULTS[k]); }
        });
        syncRows(el);
    }

    function stage(el) { return html(el); }

    if (window.ZapPopPopElementExt) {
        window.ZapPopPopElementExt.register('divider', {
            mediaStage: stage,
            fallbackInner: stage,
            hydrate: hydrate,
            syncRows: function (el) { if (el && String(el.type) === 'divider') { syncRows(el); } }
        });
    }

    $(document)
        .off('click.zppDividerTile', '#prop-divider-style-grid .zpp-div-tile')
        .on('click.zppDividerTile', '#prop-divider-style-grid .zpp-div-tile', function (e) {
            e.preventDefault();
            $('#prop-divider-style').val($(this).attr('data-divider-style')).trigger('change');
        })
        .off('change.zppDividerHist', '#panel-elem-divider .zappoppop-gp-bind')
        .on('change.zppDividerHist', '#panel-elem-divider .zappoppop-gp-bind', function () {
            var Core = window.ZapPopPopBuilderCore;
            if (Core && typeof Core.pushHistory === 'function') { Core.pushHistory(); }
        });

    $(function () { buildPicker(); });
})(window, jQuery);
