/**
 * ZapPopPop Builder Registry Module: registry-form
 * Split from builder-elements-registry.js (load order matters; see class-admin-assets.php)
 */
/* === ZAPPOPPOP_PHASE3_FORM_FIELD_VERIFICATION_START === */
(function(window, $) {
    'use strict';

    window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    var Reg = window.ZapPopPopElementsRegistry;

    function parseOptionsList(raw, fallbackList) {
        if (Array.isArray(raw) && raw.length) return raw;
        var str = $.trim(String(raw !== undefined && raw !== null ? raw : ''));
        if (!str) return fallbackList || [];
        var parts = str.indexOf('\n') !== -1 ? str.split(/\r?\n/) : str.split(',');
        var out = [];
        for (var i = 0; i < parts.length; i++) {
            var item = $.trim(parts[i]);
            if (item) out.push(item);
        }
        return out.length ? out : (fallbackList || []);
    }

    /* ZAPPOPPOP_ICON_COLOR */
    var _iconEl = null;
    function formatIconTagBase(cls, posStyle, color) {
        var c = $.trim(cls || '');
        if (c && !/^[A-Za-z][A-Za-z0-9 _-]*$/.test(c)) {
            return '<span aria-hidden="true" style="' + posStyle + 'color:' + color + ';font-size:14px;line-height:1;pointer-events:none;">' + $('<div>').text(c).html() + '</span>';
        }
        if (!c) return '';
        var full = (c.indexOf('dashicons-') === 0 && c.indexOf('dashicons ') === -1) ? ('dashicons ' + c) : c;
        return '<i class="' + full + '" style="' + posStyle + 'color:' + color + ';font-size:14px;width:14px;height:14px;line-height:1;display:inline-flex;align-items:center;justify-content:center;pointer-events:none;"></i>';
    }
    function formatIconTag(cls, posStyle) {
        var key = (String(posStyle).indexOf('right:') !== -1) ? 'iconRightColor' : 'iconLeftColor';
        var c = _iconEl && _iconEl[key];
        if (!c || !/^#[0-9a-fA-F]{3,8}$/.test(c)) { c = (_iconEl && /^#[0-9a-fA-F]{3,8}$/.test(_iconEl.fgColor || '')) ? _iconEl.fgColor : '#64748b'; } /* ZAPPOPPOP_FG_COLOR */
        return formatIconTagBase(cls, posStyle, c);
    }

    Reg.renderFormElementStage = function(el) {
        _iconEl = el || null;
        if (!el) return;
        var $node = (typeof Reg.getStageNode === 'function') ? Reg.getStageNode(el) : $();
        if (!$node || !$node.length) return;

        var rawType = String(el.type || 'text').toLowerCase().trim();
        var canonical = (Reg.ALIAS_MAP && Reg.ALIAS_MAP[rawType]) ? Reg.ALIAS_MAP[rawType] : rawType;
        if (!Reg.FORM_FAMILY || Reg.FORM_FAMILY.indexOf(canonical) === -1) return;

        var $handles = $node.children('.ui-resizable-handle, .zappoppop-resize-handle').detach();

        var align   = el.textAlign || 'left';
        var defVal  = $.trim(el.defaultValue || '');
        /* ZPP_STAGE_FONT: placeholder text uses the layer's own font so Edit Mode matches Live Preview (the real input inherits it) */
        var fTxt = 'font-size:' + (parseInt(el.fontSize, 10) || 14) + 'px;font-weight:' + (el.fontWeight || '400') + ';' + ((el.fontFamily && el.fontFamily !== 'inherit') ? 'font-family:' + String(el.fontFamily).replace(/["<>;]/g, '') + ';' : '');
        var reqStar = el.required ? ' <span style="color:#f43f5e;font-weight:700;">*</span>' : '';
        var roBadge = el.readOnly ? '<span style="font-size:9px;background:#e2e8f0;color:#475569;padding:1px 4px;border-radius:0px;margin-left:6px;flex-shrink:0;">RO</span>' : '';

        var iLeft  = $.trim(el.iconLeft || ((canonical === 'date' ? 'dashicons-calendar-alt' : (canonical === 'time' ? 'dashicons-clock' : (canonical === 'password' ? '' : (canonical === 'upload' ? 'dashicons-cloud-upload' : ''))))));
        var iRight = $.trim(el.iconRight || '');
        var offL   = (isNaN(parseInt(el.iconLeftOffset, 10)) ? 10 : parseInt(el.iconLeftOffset, 10));
        var offR   = (isNaN(parseInt(el.iconRightOffset, 10)) ? 10 : parseInt(el.iconRightOffset, 10));
        var padL   = iLeft ? (offL + 22) : 12;
        var padR   = iRight ? (offR + 22) : 12;

        var leftIconHtml  = formatIconTag(iLeft, 'position:absolute;left:' + offL + 'px;top:50%;transform:translateY(-50%);');
        var rightIconHtml = formatIconTag(iRight, 'position:absolute;right:' + offR + 'px;top:50%;transform:translateY(-50%);');

        var innerHtml = '';

        if (canonical === 'text' || canonical === 'email') {
            var ph = defVal || el.placeholder || (canonical === 'email' ? 'Enter your email address...' : 'Enter text...');
            var textCol = defVal ? '#0f172a' : '#64748b';
            innerHtml = '<div style="position:relative;width:100%;height:100%;display:flex;align-items:center;padding-left:' + padL + 'px;padding-right:' + padR + 'px;background:#ffffff;border:1px solid #cbd5e1;border-radius:0px;box-sizing:border-box;pointer-events:none;">' +
                leftIconHtml +
                '<span style="width:100%;text-align:' + align + ';color:' + textCol + ';' + fTxt + 'overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + $('<div>').text(ph).html() + reqStar + '</span>' +
                roBadge + rightIconHtml +
                '</div>';
        } else if (canonical === 'number') {
            var nPh = defVal || el.placeholder || '0';
            var minV = (el.minValue !== undefined && el.minValue !== '') ? el.minValue : (el.min !== undefined ? el.min : 0);
            var maxV = (el.maxValue !== undefined && el.maxValue !== '') ? el.maxValue : (el.max !== undefined ? el.max : 100);
            innerHtml = '<div style="position:relative;width:100%;height:100%;display:flex;align-items:center;justify-content:space-between;padding-left:' + padL + 'px;padding-right:10px;background:#ffffff;border:1px solid #cbd5e1;border-radius:0px;box-sizing:border-box;pointer-events:none;">' +
                leftIconHtml +
                '<span style="flex:1;text-align:' + align + ';color:#334155;' + fTxt + '">' + $('<div>').text(nPh).html() + reqStar + '</span>' +
                (el.unitSuffix ? '<span style="font-size:11px;color:#64748b;margin-right:6px;">' + $('<div>').text(el.unitSuffix).html() + '</span>' : '') + '<span style="font-size:9px;color:#94a3b8;margin-right:6px;">[' + minV + '–' + maxV + ']</span>' +
                '<span style="display:flex;flex-direction:column;font-size:8px;line-height:1;color:#64748b;">&#9650;<br>&#9660;</span>' +
                '</div>';
        } else if (canonical === 'tel') {
            var tPh  = defVal || el.placeholder || el.inputMask || '(555) 000-0000';
            innerHtml = '<div style="position:relative;width:100%;height:100%;display:flex;align-items:center;background:#ffffff;border:1px solid #cbd5e1;border-radius:0px;overflow:hidden;box-sizing:border-box;pointer-events:none;">' +
                /* ZAPPOPPOP_TEL_ICONS */ leftIconHtml + '<span style="flex:1;padding:0 ' + (iRight ? padR : 12) + 'px 0 ' + padL + 'px;text-align:' + align + ';color:#64748b;' + fTxt + 'overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + $('<div>').text(tPh).html() + reqStar + '</span>' +
                rightIconHtml +
                '</div>';
        } else if (canonical === 'textarea') {
            var taPh = defVal || el.placeholder || 'Write your message...';
            var maxC = parseInt(el.maxLength, 10) || 0;
            innerHtml = '<div style="position:relative;width:100%;height:100%;display:flex;flex-direction:column;justify-content:space-between;padding:8px 10px;background:#ffffff;border:1px solid #cbd5e1;border-radius:0px;box-sizing:border-box;pointer-events:none;">' +
                '<div style="text-align:' + align + ';color:#64748b;' + fTxt + 'line-height:1.4;overflow:hidden;">' + $('<div>').text(taPh).html() + reqStar + '</div>' +
                (maxC > 0 ? '<div style="text-align:right;font-size:9px;color:#94a3b8;">0 / ' + maxC + '</div>' : '') +
                '</div>';
        } else if (canonical === 'select') {
            var sOpts = parseOptionsList(el.optionsList || el.options, ['Option 1', 'Option 2', 'Option 3']);
            var sDisp = defVal || el.firstOption || el.placeholder || 'Select an option...';
            innerHtml = '<div style="position:relative;width:100%;height:100%;display:flex;align-items:center;justify-content:space-between;padding:0 12px;background:#ffffff;border:1px solid #cbd5e1;border-radius:0px;box-sizing:border-box;pointer-events:none;">' +
                '<span style="flex:1;text-align:' + align + ';color:#334155;' + fTxt + 'overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + $('<div>').text(sDisp).html() + reqStar + '</span>' +
                '<span class="dashicons dashicons-arrow-down-alt2" style="font-size:16px;width:16px;height:16px;color:#64748b;"></span>' +
                '</div>';
        } else if (canonical === 'checkbox' || canonical === 'checkboxes') {
            /* ZAPPOPPOP_CHECKBOX_STAGE_V2 */
            var cbOpts = parseOptionsList(el.optionsList || el.options, []);
            if (!cbOpts.length) { cbOpts = [el.checkboxLabel || 'I agree to the Terms and Privacy Policy']; }
            var isChecked = (el.checkedDefault === true || el.checkedDefault === 1 || el.checkedDefault === '1' || el.checkedDefault === 'true');
            var cbLay = String(el.layout || el.checkboxLayout || 'vertical').toLowerCase();
            var cbRow = (cbLay === 'horizontal' || cbLay === 'inline' || cbLay === 'row');
            var cbJ = align === 'center' ? 'center' : (align === 'right' ? 'flex-end' : 'flex-start');
            var cbTxt = 'font-size:' + (parseInt(el.fontSize, 10) || 12) + 'px;' +
                'font-weight:' + (el.fontWeight || '400') + ';' +
                'line-height:' + (parseFloat(el.lineHeight) || 1.3) + ';' +
                'letter-spacing:' + (parseFloat(el.letterSpacing) || 0) + 'px;' +
                'color:' + (el.color || '#1e293b') + ';' +
                ((el.fontFamily && el.fontFamily !== 'inherit') ? 'font-family:' + String(el.fontFamily).replace(/["<>]/g, '') + ';' : '');
            var cbItemsHtml = cbOpts.map(function(opt, idx) {
                var active = (idx === 0 && isChecked);
                return '<span style="display:inline-flex;align-items:center;gap:8px;' + cbTxt + '">' +
                    '<span style="width:16px;height:16px;border-radius:0px;border:1.5px solid ' + (active ? '#c2185b' : '#94a3b8') + ';background:' + (active ? '#c2185b' : '#ffffff') + ';color:#ffffff;display:inline-flex;align-items:center;justify-content:center;font-size:11px;line-height:1;flex-shrink:0;">' + (active ? '&#10003;' : '') + '</span>' +
                    '<span>' + $('<div>').text(opt).html() + (idx === 0 && el.termsUrl ? ' <u style="color:#0284c7;">(view)</u>' : '') + (idx === 0 ? reqStar : '') + '</span></span>';
            }).join('');
            innerHtml = '<div style="width:100%;height:100%;display:flex;flex-direction:' + (cbRow ? 'row' : 'column') + ';flex-wrap:wrap;align-items:' + (cbRow ? 'center' : cbJ) + ';justify-content:' + (cbRow ? cbJ : 'center') + ';gap:8px;padding:0 6px;box-sizing:border-box;pointer-events:none;">' + cbItemsHtml + '</div>';
        } else if (canonical === 'radio' || canonical === 'radios') {
            /* ZAPPOPPOP_RADIO_STAGE_V2 */
            var rPairs = parseOptionsList(el.optionsList || el.options, ['Choice A', 'Choice B', 'Choice C']).map(function(o) { /* ZAPPOPPOP_RADIO_LV */
                var s = String(o), i = s.indexOf('|');
                return i === -1 ? { l: $.trim(s), v: '' } : { l: $.trim(s.slice(0, i)), v: $.trim(s.slice(i + 1)) };
            });
            var rOpts = rPairs.map(function(x) { return x.l || x.v; });
            var rLay = String(el.layout || el.radioLayout || 'vertical').toLowerCase();
            var rRow = (rLay === 'horizontal' || rLay === 'inline' || rLay === 'row');
            var rJ = align === 'center' ? 'center' : (align === 'right' ? 'flex-end' : 'flex-start');
            var rTxt = 'font-size:' + (parseInt(el.fontSize, 10) || 12) + 'px;' +
                'font-weight:' + (el.fontWeight || '400') + ';' +
                'line-height:' + (parseFloat(el.lineHeight) || 1.3) + ';' +
                'letter-spacing:' + (parseFloat(el.letterSpacing) || 0) + 'px;' +
                'color:' + (el.color || '#1e293b') + ';' +
                ((el.fontFamily && el.fontFamily !== 'inherit') ? 'font-family:' + String(el.fontFamily).replace(/["<>]/g, '') + ';' : '');
            var rHtml = rOpts.map(function(opt, idx) {
                var isSel = defVal ? (opt.toLowerCase() === defVal.toLowerCase() || (!!rPairs[idx].v && rPairs[idx].v.toLowerCase() === defVal.toLowerCase())) : false;
                return '<span style="display:inline-flex;align-items:center;gap:8px;' + rTxt + '">' +
                    '<span style="width:16px;height:16px;border-radius:50%;border:1.5px solid ' + (isSel ? '#c2185b' : '#94a3b8') + ';display:inline-flex;align-items:center;justify-content:center;background:#ffffff;flex-shrink:0;">' +
                    (isSel ? '<span style="width:8px;height:8px;border-radius:50%;background:#c2185b;"></span>' : '') +
                    '</span><span>' + $('<div>').text(opt).html() + (idx === 0 ? reqStar : '') + '</span></span>';
            }).join('');
            innerHtml = '<div style="width:100%;height:100%;display:flex;flex-direction:' + (rRow ? 'row' : 'column') + ';flex-wrap:wrap;align-items:' + (rRow ? 'center' : rJ) + ';justify-content:' + (rRow ? rJ : 'center') + ';gap:8px;padding:0 6px;box-sizing:border-box;pointer-events:none;">' + rHtml + '</div>';
        } else if (canonical === 'checkboxgroup') {
            /* ZAPPOPPOP_CBGROUP_STAGE */
            var gPairs = parseOptionsList(el.optionsList || el.options, ['Choice A', 'Choice B', 'Choice C']).map(function(o) {
                var s0 = String(o), i0 = s0.indexOf('|');
                return i0 === -1 ? { l: $.trim(s0), v: '' } : { l: $.trim(s0.slice(0, i0)), v: $.trim(s0.slice(i0 + 1)) };
            });
            var gDefs = defVal ? defVal.split(',').map(function(x) { return $.trim(x).toLowerCase(); }) : [];
            var gLay = String(el.layout || 'vertical').toLowerCase();
            var gRow = (gLay === 'horizontal' || gLay === 'inline' || gLay === 'row');
            var gJ = align === 'center' ? 'center' : (align === 'right' ? 'flex-end' : 'flex-start');
            var gTxt = 'font-size:' + (parseInt(el.fontSize, 10) || 12) + 'px;' +
                'font-weight:' + (el.fontWeight || '400') + ';' +
                'line-height:' + (parseFloat(el.lineHeight) || 1.3) + ';' +
                'letter-spacing:' + (parseFloat(el.letterSpacing) || 0) + 'px;' +
                'color:' + (el.color || '#1e293b') + ';' +
                ((el.fontFamily && el.fontFamily !== 'inherit') ? 'font-family:' + String(el.fontFamily).replace(/["<>]/g, '') + ';' : '');
            var gHtml = gPairs.map(function(it, idx) {
                var on = gDefs.length && (gDefs.indexOf(it.l.toLowerCase()) !== -1 || (it.v && gDefs.indexOf(it.v.toLowerCase()) !== -1));
                return '<span style="display:inline-flex;align-items:center;gap:8px;' + gTxt + '">' +
                    '<span style="width:16px;height:16px;border-radius:0px;border:1.5px solid ' + (on ? '#c2185b' : '#94a3b8') + ';background:' + (on ? '#c2185b' : '#ffffff') + ';color:#ffffff;display:inline-flex;align-items:center;justify-content:center;font-size:11px;line-height:1;flex-shrink:0;">' + (on ? '&#10003;' : '') + '</span>' +
                    '<span>' + $('<div>').text(it.l || it.v).html() + (idx === 0 ? reqStar : '') + '</span></span>';
            }).join('');
            innerHtml = '<div style="width:100%;height:100%;display:flex;flex-direction:' + (gRow ? 'row' : 'column') + ';flex-wrap:wrap;align-items:' + (gRow ? 'center' : gJ) + ';justify-content:' + (gRow ? gJ : 'center') + ';gap:8px;padding:0 6px;box-sizing:border-box;pointer-events:none;">' + gHtml + '</div>';
        } else if (canonical === 'multiselect') {
            var mOpts = parseOptionsList(el.optionsList || el.options, ['Marketing', 'Design', 'Development']);
            var maxS  = parseInt(el.maxSelections || el.maxSelect, 10) || 0;
            var pills = mOpts.slice(0, 4).map(function(o, i) {
                var sel = (i === 0);
                return '<span style="padding:2px 7px;border-radius:0px;font-size:' + (parseInt(el.fontSize, 10) || 10) + 'px;font-weight:600;background:' + (sel ? '#c2185b' : '#f1f5f9') + ';color:' + (sel ? '#ffffff' : '#475569') + ';border:1px solid ' + (sel ? '#c2185b' : '#cbd5e1') + ';">' + $('<div>').text(o).html() + '</span>';
            }).join('');
            innerHtml = '<div style="width:100%;height:100%;background:#ffffff;border:1px solid #cbd5e1;border-radius:0px;padding:6px 8px' + (maxS > 0 ? ' 16px' : '') + ';position:relative;display:flex;flex-wrap:wrap;align-items:center;gap:5px;box-sizing:border-box;pointer-events:none;">' +
                pills + (maxS > 0 ? '<span style="position:absolute;right:8px;bottom:3px;margin:0;font-size:10px;line-height:1;font-weight:600;color:#64748b;white-space:nowrap;">Max: ' + maxS + '</span>' : '') +
                '</div>';
        } else if (window.ZapPopPopElementExt && window.ZapPopPopElementExt.has(canonical, 'stage')) { /* ZAPPOPPOP_EXT_STAGE */
            innerHtml = window.ZapPopPopElementExt.call(canonical, 'stage', [el, { align: align, reqStar: reqStar, defVal: defVal }]) || '';
        } else if (canonical === 'date') {
            var dFmt = el.dateFormat || 'YYYY-MM-DD';
            var dPh  = defVal || el.placeholder || dFmt;
            innerHtml = '<div style="position:relative;width:100%;height:100%;display:flex;align-items:center;justify-content:space-between;padding-left:' + padL + 'px;padding-right:10px;background:#ffffff;border:1px solid #cbd5e1;border-radius:0px;box-sizing:border-box;pointer-events:none;">' +
                leftIconHtml +
                '<span style="flex:1;text-align:' + align + ';color:#334155;' + fTxt + '">' + $('<div>').text(dPh).html() + reqStar + '</span>' +
                '<span style="font-size:9px;color:#94a3b8;background:#f1f5f9;padding:2px 5px;border-radius:0px;">' + dFmt + '</span>' + rightIconHtml +
                '</div>';
        } else if (canonical === 'time') {
            var tFmt  = el.timeFormat || '12h';
            var tStep = parseInt(el.timeStep, 10) || parseInt(el.minuteStep, 10) || 15;
            var tmPh  = defVal || el.placeholder || (tFmt === '24h' ? '14:00' : '02:00 PM');
            innerHtml = '<div style="position:relative;width:100%;height:100%;display:flex;align-items:center;justify-content:space-between;padding-left:' + padL + 'px;padding-right:10px;background:#ffffff;border:1px solid #cbd5e1;border-radius:0px;box-sizing:border-box;pointer-events:none;">' +
                leftIconHtml +
                '<span style="flex:1;text-align:' + align + ';color:#334155;' + fTxt + '">' + $('<div>').text(tmPh).html() + reqStar + '</span>' +
                '<span style="font-size:9px;color:#94a3b8;background:#f1f5f9;padding:2px 5px;border-radius:0px;">' + tFmt + ' (' + tStep + 'm)</span>' + rightIconHtml +
                '</div>';
        } else if (canonical === 'upload') {
            /* ZAPPOPPOP_UPLOAD_STAGE_V2: icons + offsets + default text */
            var uPh   = el.placeholder || 'Choose file or drag here...';
            var uExts = el.allowedExtensions || el.allowedExts || '.jpg,.png,.pdf';
            var uMax  = parseInt(el.maxFileSize, 10) || 5;
            var uAl   = el.textAlign || 'center';
            var uJ    = uAl === 'left' ? 'flex-start' : (uAl === 'right' ? 'flex-end' : 'center');
            var uStack = (uAl === 'center' && (parseInt(el.height, 10) || 0) >= 72 && !!iLeft); /* ZPP_UPLOAD_STACK */
            var uLeftIcon = uStack ? formatIconTag(iLeft, 'font-size:26px;line-height:1;') : leftIconHtml;
            innerHtml = '<div style="position:relative;width:100%;height:100%;border:1.5px dashed #94a3b8;border-radius:0px;background:#f8fafc;display:flex;align-items:center;justify-content:' + uJ + ';' + (uStack ? 'flex-direction:column;gap:4px;padding:8px 12px;' : 'gap:8px;padding:6px ' + padR + 'px 6px ' + padL + 'px;') + 'box-sizing:border-box;pointer-events:none;">' +
                uLeftIcon +
                '<div style="display:flex;flex-direction:column;line-height:1.2;min-width:0;text-align:' + uAl + ';">' +
                    '<span style="font-size:11px;font-weight:600;color:#334155;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + $('<div>').text(uPh).html() + reqStar + '</span>' +
                    '<span style="font-size:9px;color:#64748b;">' + $('<div>').text(uExts).html() + ' (Max ' + uMax + 'MB)</span>' +
                '</div>' +
                rightIconHtml +
                '</div>';
        } else if (canonical === 'password') {
            /* ZAPPOPPOP_PASSWORD_STAGE_V3: WordPress-login style, eye = 40px dashicon button */
            var pwPh = el.placeholder || 'Enter password...';
            var showEye = (el.showEyeToggle !== false && el.showEyeToggle !== 'false' && el.showEyeToggle !== 0 && el.showEyeToggle !== '0');
            var pwRightPos = offR + (showEye ? 40 : 0);
            var pwRightIcon = formatIconTag(iRight, 'position:absolute;right:' + pwRightPos + 'px;top:50%;transform:translateY(-50%);');
            var pwPadR = Math.max(showEye ? 44 : 12, iRight ? (pwRightPos + 22) : 0);
            innerHtml = '<div class="zappoppop-pw-stage" style="position:relative;width:100%;height:100%;display:flex;align-items:center;padding-left:' + padL + 'px;padding-right:' + pwPadR + 'px;background:#ffffff;border:1px solid #cbd5e1;border-radius:0px;box-sizing:border-box;pointer-events:none;">' +
                leftIconHtml +
                '<span class="zappoppop-pw-prev-text" data-ph="' + $('<div>').text(pwPh).html().replace(/"/g, '&quot;') + '" style="flex:1;text-align:' + align + ';color:#64748b;' + fTxt + 'overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + $('<div>').text(pwPh).html() + reqStar + '</span>' +
                pwRightIcon +
                (showEye ? '<span class="zappoppop-pw-prev-eye dashicons dashicons-visibility" aria-label="Show password" style="position:absolute;right:0;top:0;width:40px;height:100%;display:flex;align-items:center;justify-content:center;font-size:20px;line-height:20px;color:#2271b1;cursor:pointer;pointer-events:auto;"></span>' : '') +
                '</div>';
        }

        if (innerHtml) {
            $node.html(innerHtml).append($handles);
        }
        if (typeof Reg.applyStyleToStageNode === 'function') {
            Reg.applyStyleToStageNode(el);
        }
        if (window.ZapPopPopElementExt) { window.ZapPopPopElementExt.call(canonical, 'stageDone', [$node, el]); } /* ZAPPOPPOP_EXT_STAGE_DONE */
        /* ZAPPOPPOP_TF_NOPAD */
        if ((canonical === 'text' || canonical === 'email' || canonical === 'number' || canonical === 'tel' || canonical === 'textarea' || canonical === 'select' || canonical === 'checkbox' || canonical === 'radio' || canonical === 'radios' || canonical === 'checkboxgroup' || canonical === 'multiselect') && $node[0]) {
            $node[0].style.setProperty('padding', '0', 'important');
        }
    };

    function bindPhase3FormVerification() {
        // 1. Live 2-way binding for all 16 Form Family (.zappoppop-gp-bind) controls
        $(document).off('input.p3FormBind change.p3FormBind', '[data-elem-family="form"] .zappoppop-gp-bind')
                   .on('input.p3FormBind change.p3FormBind', '[data-elem-family="form"] .zappoppop-gp-bind', function() {
            var el = Reg.resolveElement();
            if (!el) return;
            var $inp =$(this);
            var prop = $inp.data('prop');
            if (!prop) return;
            var val = $inp.is(':checkbox') ? $inp.is(':checked') :$inp.val();
            el[prop] = val;
            Reg.renderFormElementStage(el);
        });

        // 2. Re-render Form Element Stage when Style Icons/Alignment, Required, Data Default/ReadOnly, or Advanced Mask change
        var crossTabSelectors = [
            '#prop-gp-required', '#prop-form-icon-left', '#prop-form-icon-left-offset',
            '#prop-form-icon-right', '#prop-form-icon-right-offset', '#prop-gp-style-css-class',
            '#prop-data-default', '#prop-data-readonly', '#prop-adv-id', '#prop-adv-mask'
        ].join(', ');

        $(document).off('input.p3CrossTab change.p3CrossTab', crossTabSelectors)
                   .on('input.p3CrossTab change.p3CrossTab', crossTabSelectors, function() {
            var el = Reg.resolveElement();
            if (!el) return;
            Reg.renderFormElementStage(el);
        });

        $(document).off('click.p3AlignSeg', '#gp-form-text-align-group .zappoppop-align-seg-btn')
                   .on('click.p3AlignSeg', '#gp-form-text-align-group .zappoppop-align-seg-btn', function() {
            var el = Reg.resolveElement();
            if (!el) return;
            el.textAlign = $(this).attr('data-align') || 'left';
            Reg.renderFormElementStage(el);
        });
    }

    $(function() {
        bindPhase3FormVerification();
        setTimeout(bindPhase3FormVerification, 140);
    });
    bindPhase3FormVerification();
})(window, jQuery);
/* === ZAPPOPPOP_PHASE3_FORM_FIELD_VERIFICATION_END === */

/* === ZAPPOPPOP_DATE_PREVIEW_PICKER_START === */
(function(window, $) {
    'use strict';
    var Reg = window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    var down = null;
    /* ZAPPOPPOP_DATE_PREVIEW_ONLY */
    function inPreviewMode() {
        var C = window.ZapPopPopBuilderCanvas, P = window.ZapPopPopBuilderPreview;
        return !!((C && C.isPreview) || (P && P.isOpen));
    }

    function pad(n) { return (n < 10 ? '0' : '') + n; }

    function fmtDate(iso, fmt) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso || '');
        if (!m) return '';
        if (fmt === 'MM/DD/YYYY') return m[2] + '/' + m[3] + '/' + m[1];
        if (fmt === 'DD/MM/YYYY') return m[3] + '/' + m[2] + '/' + m[1];
        return iso;
    }

    function closeNative() { $('#zappoppop-date-preview-native').remove(); }

    function openPicker($item, el) {
        closeNative();
        var r = $item[0].getBoundingClientRect();
        var inp = document.createElement('input');
        inp.type = 'date';
        inp.id = 'zappoppop-date-preview-native';
        inp.setAttribute('lang', 'en'); /* ZAPPOPPOP_DATE_NATIVE_LANG */
        if (el.minDate) inp.min = String(el.minDate);
        if (el.maxDate) inp.max = String(el.maxDate);
        inp.style.cssText = 'position:fixed;left:' + r.left + 'px;top:' + r.top + 'px;width:' +
            Math.max(r.width, 140) + 'px;height:' + Math.max(r.height, 28) +
            'px;opacity:0.01;z-index:2147483000;border:0;padding:0;margin:0;';
        document.body.appendChild(inp);

        var $span = $item.find('span[style*="flex:1"]').first();
        $(inp).on('change', function() {
            if (this.value) {
                $span.text(fmtDate(this.value, el.dateFormat || 'YYYY-MM-DD')).css('color', '#0f172a');
            }
            setTimeout(closeNative, 50);
        }).on('blur', function() { setTimeout(closeNative, 200); });

        try {
            inp.focus();
            if (typeof inp.showPicker === 'function') { inp.showPicker(); }   /* Chrome, Edge, Safari 16+, Firefox 101+ */
            else { inp.click(); }
        } catch (err) { try { inp.click(); } catch (e2) {} }
    }

    $(document).off('mousedown.zppDatePrev touchstart.zppDatePrev', '.zappoppop-canvas-item')
        .on('mousedown.zppDatePrev touchstart.zppDatePrev', '.zappoppop-canvas-item', function(e) {
            if (!inPreviewMode()) { down = null; return; }
            var t = (e.originalEvent && e.originalEvent.touches && e.originalEvent.touches[0]) || e;
            down = { x: t.clientX, y: t.clientY, node: this };
        });

    $(document).off('mouseup.zppDatePrev touchend.zppDatePrev')
        .on('mouseup.zppDatePrev touchend.zppDatePrev', function(e) {
            if (!down) return;
            if (!inPreviewMode()) { down = null; closeNative(); return; }
            var d = down; down = null;
            var t = (e.originalEvent && e.originalEvent.changedTouches && e.originalEvent.changedTouches[0]) || e;
            if (Math.abs(t.clientX - d.x) > 4 || Math.abs(t.clientY - d.y) > 4) return;   /* drag, not click */
            var $item = $(d.node);
            if (!$item.length || !$(e.target).closest($item).length) return;
            setTimeout(function() {      /* wait for selection to update */
                var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement() : null;
                if (!el) return;
                var raw = String(el.type || '').toLowerCase();
                var canon = (Reg.ALIAS_MAP && Reg.ALIAS_MAP[raw]) ? Reg.ALIAS_MAP[raw] : raw;
                if (canon !== 'date') return;
                var id = $item.data('id');
                if (id && el.id && String(id) !== String(el.id)) return;
                openPicker($item, el);
            }, 0);
        });

    $(document).off('mousedown.zppDatePrevClose').on('mousedown.zppDatePrevClose', function(e) {
        if (e.target && e.target.id !== 'zappoppop-date-preview-native') { closeNative(); }
    });
})(window, jQuery);
/* === ZAPPOPPOP_DATE_PREVIEW_PICKER_END === */

/* === ZAPPOPPOP_DATE_HYDRATE_START === */
(function(window, $) {
    'use strict';
    var Reg = window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    function hydrate() {
        var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement() : null;
        if (!el) return;
        var raw = String(el.type || '').toLowerCase();
        var canon = (Reg.ALIAS_MAP && Reg.ALIAS_MAP[raw]) ? Reg.ALIAS_MAP[raw] : raw;
        if (canon !== 'date') return;
        $('#prop-date-placeholder').val(el.placeholder || '');
        $('#prop-date-format').val(el.dateFormat || 'YYYY-MM-DD');
        $('#prop-date-min').val(el.minDate || '');
        $('#prop-date-max').val(el.maxDate || '');
    }
    $(document).off('click.zppDateHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab]')
        .on('click.zppDateHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab]', function() {
            [30, 150, 400].forEach(function(ms) { setTimeout(hydrate, ms); });
        });
})(window, jQuery);
/* === ZAPPOPPOP_DATE_HYDRATE_END === */

/* === ZAPPOPPOP_TIME_HYDRATE_START === */
(function(window, $) {
    'use strict';
    var Reg = window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    function hydrateTime() {
        var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement() : null;
        if (!el) return;
        var raw = String(el.type || '').toLowerCase();
        var canon = (Reg.ALIAS_MAP && Reg.ALIAS_MAP[raw]) ? Reg.ALIAS_MAP[raw] : raw;
        if (canon !== 'time') return;
        $('#prop-time-placeholder').val(el.placeholder || '');
        $('#prop-time-format').val(el.timeFormat === '24h' ? '24h' : '12h');
        $('#prop-time-step').val(String(parseInt(el.timeStep, 10) || parseInt(el.minuteStep, 10) || 15));
    }
    $(document).off('click.zppTimeHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab]')
        .on('click.zppTimeHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab]', function() {
            [30, 150, 400].forEach(function(ms) { setTimeout(hydrateTime, ms); });
        });
})(window, jQuery);
/* === ZAPPOPPOP_TIME_HYDRATE_END === */

/* === ZAPPOPPOP_UPLOAD_HYDRATE_START === */
(function(window, $) {
    'use strict';
    var Reg = window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    /* ZAPPOPPOP_UPLOAD_STYLE: Upload hides Opacity, Background, Padding, Box Shadow, Custom CSS & Inline Styles (+ icons card) */
    if (!document.getElementById('zappoppop-upload-style-css')) {
        var st = document.createElement('style');
        st.id = 'zappoppop-upload-style-css';
        st.appendChild(document.createTextNode(
            '#insp-tab-style.zappoppop-up-style #insp-section-opacity,' +
            '#insp-tab-style.zappoppop-up-style #insp-section-bg-color,' +
            '#insp-tab-style.zappoppop-up-style #insp-section-padding,' +
            '#insp-tab-style.zappoppop-up-style #insp-section-shadow,' +
            '#insp-tab-style.zappoppop-up-style #insp-section-custom-css { display: none !important; }' +
            '#insp-tab-style.zappoppop-up-style #insp-section-typography,' +
            '#insp-tab-style.zappoppop-up-style #insp-section-border,' +
            '#insp-tab-style.zappoppop-up-style #zappoppop-form-icons-card { display: block !important; }'
        ));
        (document.head || document.documentElement).appendChild(st);
    }
    function isUpload() {
        var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement() : null;
        if (!el) return null;
        var raw = String(el.type || '').toLowerCase();
        var canon = (Reg.ALIAS_MAP && Reg.ALIAS_MAP[raw]) ? Reg.ALIAS_MAP[raw] : raw;
        return (canon === 'upload' || canon === 'file' || raw === 'upload' || raw === 'file') ? el : false;
    }
    function hydrateUpload() {
        var el = isUpload();
        $('#insp-tab-style').toggleClass('zappoppop-up-style', !!el);
        if (!el) return;
        $('#prop-upload-label').val(el.placeholder || '');
        $('#prop-upload-exts').val(el.allowedExtensions || el.allowedExts || '');
        $('#prop-upload-maxsize').val(parseInt(el.maxFileSize, 10) || 10);
        $('#prop-upload-multiple').prop('checked', el.multiUpload === true || el.multiUpload === 1 || el.multiUpload === '1' || el.multiUpload === 'true');
        $('#prop-upload-maxfiles').val(parseInt(el.maxFiles, 10) || '');
        $('#prop-upload-errmsg').val(el.uploadErrorMessage || '');
        $('#prop-upload-maxfiles-row').toggle($('#prop-upload-multiple').is(':checked'));
    }
    $(document).off('click.zppUploadHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab], .zappoppop-ribbon-btn, .zappoppop-ribbon-tool')
        .on('click.zppUploadHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab], .zappoppop-ribbon-btn, .zappoppop-ribbon-tool', function() {
            [30, 150, 400, 800].forEach(function(ms) { setTimeout(hydrateUpload, ms); });
        });
    /* Re-assert after the registry sync pass so other toggles cannot clear the class */
    if (typeof Reg.hydrateCoreAndStyleFields === 'function' && !Reg._uploadStyleHooked) {
        Reg._uploadStyleHooked = true;
        var origHy = Reg.hydrateCoreAndStyleFields;
        Reg.hydrateCoreAndStyleFields = function(el) {
            var r = origHy.apply(this, arguments);
            var t = String((el && el.type) || '').toLowerCase();
            $('#insp-tab-style').toggleClass('zappoppop-up-style', t === 'upload' || t === 'file');
            return r;
        };
    }
})(window, jQuery);
/* === ZAPPOPPOP_UPLOAD_HYDRATE_END === */

/* === ZAPPOPPOP_UPLOAD_PREVIEW_START === */
(function(window, $) {
    'use strict';
    var Reg = window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    var store = {};
    var down = null;

    function inPreviewMode() {
        var C = window.ZapPopPopBuilderCanvas, P = window.ZapPopPopBuilderPreview;
        return !!((C && C.isPreview) || (P && P.isOpen));
    }
    var lastErr = '';
    function sizeMsg(el, f, maxMb) {
        var t = $.trim(String(el.uploadErrorMessage || '')) || 'File too large. Maximum size is {max}MB.';
        return t.replace(/\{max\}/g, maxMb).replace(/\{file\}/g, f.name);
    }
    function fmtSize(b) {
        if (b >= 1048576) return (b / 1048576).toFixed(1) + ' MB';
        if (b >= 1024) return Math.round(b / 1024) + ' KB';
        return b + ' B';
    }
    function allowedList(el) {
        var raw = String(el.allowedExtensions || el.allowedExts || '.jpg,.png,.pdf');
        return raw.split(/[\s,;]+/).map(function(x) { x = $.trim(x).toLowerCase(); return x ? '.' + x.replace(/^\./, '') : ''; }).filter(Boolean);
    }
    function render($item, id) {
        $item.children('.zappoppop-up-prev-list').remove();
        var files = store[id] || [];
        if (!files.length && !lastErr) return;
        var $list = $('<div class="zappoppop-up-prev-list"></div>').css({
            position: 'absolute', left: 0, top: '100%', marginTop: '4px', width: '100%', zIndex: 60,
            display: 'flex', flexDirection: 'column', gap: '4px', pointerEvents: 'auto'
        });
        if (lastErr) {
            $('<div class="zappoppop-up-prev-err"></div>').text(lastErr).css({ color: '#b91c1c', background: '#fef2f2', border: '1px solid #fecaca', borderRadius: '0px', padding: '3px 6px', fontSize: '11px', boxSizing: 'border-box' }).appendTo($list);
            lastErr = '';
        }
        files.forEach(function(f, i) {
            var $row = $('<div></div>').css({
                display: 'flex', alignItems: 'center', gap: '6px', background: '#ffffff', border: '1px solid #cbd5e1',
                borderRadius: '0px', padding: '3px 6px', fontSize: '11px', color: '#334155', boxSizing: 'border-box'
            });
            $('<span></span>').text(f.name).css({ flex: '1 1 auto', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }).appendTo($row);
            $('<span></span>').text(fmtSize(f.size)).css({ fontSize: '9px', color: '#94a3b8', flexShrink: 0 }).appendTo($row);
            $('<button type="button" class="zappoppop-up-prev-remove" aria-label="Remove file"></button>').text('\u00d7').attr('data-idx', i).css({
                border: 'none', background: '#fee2e2', color: '#b91c1c', borderRadius: '50%', width: '16px', height: '16px',
                lineHeight: '14px', padding: 0, cursor: 'pointer', fontSize: '13px', flexShrink: 0
            }).appendTo($row);
            $list.append($row);
        });
        $item.append($list);
    }
    function openPicker($item, el) {
        $('#zappoppop-up-prev-native').remove();
        var inp = document.createElement('input');
        inp.type = 'file';
        inp.id = 'zappoppop-up-prev-native';
        inp.accept = allowedList(el).join(',');
        var multi = (el.multiUpload === true || el.multiUpload === 1 || el.multiUpload === '1' || el.multiUpload === 'true');
        if (multi) inp.multiple = true;
        inp.style.cssText = 'position:fixed;left:-9999px;top:0;opacity:0;';
        document.body.appendChild(inp);
        var id = String(el.id);
        $(inp).on('change', function() {
            var maxMb = parseInt(el.maxFileSize, 10) || 0;
            var allowed = allowedList(el);
            var picked = Array.prototype.slice.call(inp.files || []);
            var ok = [], err = '';
            picked.forEach(function(f) {
                var nm = String(f.name).toLowerCase();
                var ext = nm.lastIndexOf('.') > -1 ? nm.slice(nm.lastIndexOf('.')) : '';
                if (maxMb && f.size > maxMb * 1048576) { err = err || sizeMsg(el, f, maxMb); return; }
                if (allowed.length && allowed.indexOf(ext) === -1) { err = err || ('File type not allowed: ' + f.name); return; }
                ok.push(f);
            });
            var combined = multi ? (store[id] || []).concat(ok) : ok.slice(0, 1);
            var maxF = multi ? (parseInt(el.maxFiles, 10) || 0) : 1;
            if (multi && maxF && combined.length > maxF) {
                err = err || ('You can upload up to ' + maxF + ' files.');
                combined = combined.slice(0, maxF);
            }
            store[id] = combined;
            lastErr = err;
            render($item, id);
            $(inp).remove();
        });
        try { inp.click(); } catch (e) {}
    }

    $(document).off('mousedown.zppUpPrev touchstart.zppUpPrev', '.zappoppop-canvas-item')
        .on('mousedown.zppUpPrev touchstart.zppUpPrev', '.zappoppop-canvas-item', function(e) {
            if (!inPreviewMode() || $(e.target).closest('.zappoppop-up-prev-remove').length) { down = null; return; }
            var t = (e.originalEvent && e.originalEvent.touches && e.originalEvent.touches[0]) || e;
            down = { x: t.clientX, y: t.clientY, node: this };
        });
    $(document).off('mouseup.zppUpPrev touchend.zppUpPrev')
        .on('mouseup.zppUpPrev touchend.zppUpPrev', function(e) {
            if (!down) return;
            if (!inPreviewMode()) { down = null; return; }
            var d = down; down = null;
            var t = (e.originalEvent && e.originalEvent.changedTouches && e.originalEvent.changedTouches[0]) || e;
            if (Math.abs(t.clientX - d.x) > 4 || Math.abs(t.clientY - d.y) > 4) return;
            var $item = $(d.node);
            if ($(e.target).closest('.zappoppop-up-prev-list').length) return;
            var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement($item.attr('data-id') || $item.data('id')) : null;
            if (!el) return;
            var raw = String(el.type || '').toLowerCase();
            var canon = (Reg.ALIAS_MAP && Reg.ALIAS_MAP[raw]) ? Reg.ALIAS_MAP[raw] : raw;
            if (canon !== 'upload') return;
            openPicker($item, el);
        });
    $(document).off('click.zppUpPrevRemove', '.zappoppop-up-prev-remove')
        .on('click.zppUpPrevRemove', '.zappoppop-up-prev-remove', function(e) {
            e.preventDefault(); e.stopPropagation();
            var $item = $(this).closest('.zappoppop-canvas-item');
            var id = String($item.attr('data-id') || $item.data('id') || '');
            var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement(id) : null;
            var key = el && el.id ? String(el.id) : id;
            var idx = parseInt($(this).attr('data-idx'), 10);
            if (store[key]) { store[key].splice(idx, 1); }
            render($item, key);
        });
})(window, jQuery);
/* === ZAPPOPPOP_UPLOAD_PREVIEW_END === */

/* === ZAPPOPPOP_UPLOAD_TOGGLE_START === */
(function($) {
    'use strict';
    $(document).off('change.zppUpMulti', '#prop-upload-multiple').on('change.zppUpMulti', '#prop-upload-multiple', function() {
        $('#prop-upload-maxfiles-row').toggle($(this).is(':checked'));
    });
})(jQuery);
/* === ZAPPOPPOP_UPLOAD_TOGGLE_END === */

/* === ZAPPOPPOP_PASSWORD_HYDRATE_START === */
(function(window, $) {
    'use strict';
    var Reg = window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    /* ZAPPOPPOP_PASSWORD_STYLE: hides Opacity, Background, Padding, Box Shadow, Custom CSS & Inline Styles */
    if (!document.getElementById('zappoppop-password-style-css')) {
        var st = document.createElement('style');
        st.id = 'zappoppop-password-style-css';
        st.appendChild(document.createTextNode(
            '#insp-tab-style.zappoppop-pw-style #insp-section-opacity,' +
            '#insp-tab-style.zappoppop-pw-style #insp-section-bg-color,' +
            '#insp-tab-style.zappoppop-pw-style #insp-section-padding,' +
            '#insp-tab-style.zappoppop-pw-style #insp-section-shadow,' +
            '#insp-tab-style.zappoppop-pw-style #insp-section-custom-css { display: none !important; }' +
            '#insp-tab-style.zappoppop-pw-style #insp-section-typography,' +
            '#insp-tab-style.zappoppop-pw-style #insp-section-border,' +
            '#insp-tab-style.zappoppop-pw-style #zappoppop-form-icons-card { display: block !important; }'
        ));
        (document.head || document.documentElement).appendChild(st);
    }
    function pwEl() {
        var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement() : null;
        if (!el) return null;
        return String(el.type || '').toLowerCase() === 'password' ? el : false;
    }
    function hydratePw() {
        var el = pwEl();
        $('#insp-tab-style').toggleClass('zappoppop-pw-style', !!el);
        if (!el) return;
        $('#prop-password-placeholder').val(el.placeholder || '');
        $('#prop-password-minlength').val(parseInt(el.minLength, 10) || '');
        $('#prop-password-eye').prop('checked', !(el.showEyeToggle === false || el.showEyeToggle === 'false' || el.showEyeToggle === 0 || el.showEyeToggle === '0'));
        $('#prop-password-autocomplete').val(el.autocomplete || 'current-password');
    }
    $(document).off('click.zppPwHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab], .zappoppop-ribbon-btn, .zappoppop-ribbon-tool')
        .on('click.zppPwHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab], .zappoppop-ribbon-btn, .zappoppop-ribbon-tool', function() {
            [30, 150, 400, 800].forEach(function(ms) { setTimeout(hydratePw, ms); });
        });
    if (typeof Reg.hydrateCoreAndStyleFields === 'function' && !Reg._pwStyleHooked) {
        Reg._pwStyleHooked = true;
        var origHy = Reg.hydrateCoreAndStyleFields;
        Reg.hydrateCoreAndStyleFields = function(el) {
            var r = origHy.apply(this, arguments);
            var isPw = String((el && el.type) || '').toLowerCase() === 'password';
            $('#insp-tab-style').toggleClass('zappoppop-pw-style', isPw);
            if (isPw) { setTimeout(hydratePw, 0); }
            return r;
        };
    }
})(window, jQuery);
/* === ZAPPOPPOP_PASSWORD_HYDRATE_END === */

/* === ZAPPOPPOP_PASSWORD_PREVIEW_START === */
(function(window, $) {
    'use strict';
    function inPreviewMode() {
        var C = window.ZapPopPopBuilderCanvas, P = window.ZapPopPopBuilderPreview;
        return !!((C && C.isPreview) || (P && P.isOpen));
    }
    function ensureInput($stage) {
        var $in = $stage.find('.zappoppop-pw-prev-input');
        if ($in.length) return $in;
        var $txt = $stage.find('.zappoppop-pw-prev-text');
        if (!$txt.length) return $();
        var $n = $('<input type="password" class="zappoppop-pw-prev-input" autocomplete="off" spellcheck="false" autocapitalize="off">')
            .attr('placeholder', $txt.attr('data-ph') || '')
            .css({ flex: '1 1 auto', minWidth: 0, width: '100%', border: 0, outline: 0, background: 'transparent', fontSize: '12px', color: '#0f172a', textAlign: $txt.css('text-align'), pointerEvents: 'auto', padding: 0, margin: 0, height: '100%', boxShadow: 'none' });
        $n.on('mousedown mouseup click touchstart', function(e) { e.stopPropagation(); });
        $txt.replaceWith($n);
        return $n;
    }
    function toggle($stage) {
        var $in = ensureInput($stage), $eye = $stage.find('.zappoppop-pw-prev-eye');
        if (!$in.length) return;
        var show = $in.attr('type') === 'password';
        $in.attr('type', show ? 'text' : 'password');
        $eye.toggleClass('dashicons-visibility', !show).toggleClass('dashicons-hidden', show).attr('aria-label', show ? 'Hide password' : 'Show password');
        try { $in[0].focus(); var l = $in.val().length; $in[0].setSelectionRange(l, l); } catch (e) {}
    }
    document.addEventListener('mousedown', function(e) {
        if (!inPreviewMode() || !e.target || !e.target.closest) return;
        var eye = e.target.closest('.zappoppop-pw-prev-eye');
        var stage = e.target.closest('.zappoppop-canvas-item');
        var $stage = stage ? $(stage).find('.zappoppop-pw-stage').first() : $();
        if (!$stage.length) return;
        if (eye) {
            e.preventDefault(); e.stopPropagation();
            toggle($stage);
        } else if (!$(e.target).closest('.zappoppop-pw-prev-input').length) {
            var $in = ensureInput($stage);
            setTimeout(function() { try { $in[0].focus(); } catch (er) {} }, 0);
        }
    }, true);
    document.addEventListener('click', function(e) {
        if (inPreviewMode() && e.target && e.target.closest && e.target.closest('.zappoppop-pw-prev-eye')) { e.preventDefault(); e.stopPropagation(); }
    }, true);
})(window, jQuery);
/* === ZAPPOPPOP_PASSWORD_PREVIEW_END === */

/* === ZAPPOPPOP_ICON_COLOR_BIND_START === */
(function(window, $) {
    'use strict';
    var Reg = window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    var SEL = '#prop-form-icon-left-color, #prop-form-icon-right-color';
    $(document).off('input.zppIconColor change.zppIconColor', SEL).on('input.zppIconColor change.zppIconColor', SEL, function(e) {
        var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement() : null;
        if (!el) return;
        var v = $(this).val();
        if (this.id === 'prop-form-icon-left-color') { el.iconLeftColor = v; } else { el.iconRightColor = v; }
        if (typeof Reg.renderFormElementStage === 'function') { Reg.renderFormElementStage(el); }
        if (e.type === 'change' && window.ZapPopPopBuilderCore && typeof window.ZapPopPopBuilderCore.pushHistory === 'function') {
            window.ZapPopPopBuilderCore.pushHistory();
        }
    });
    $(document).off('click.zppIconColorReset', '.zappoppop-icon-color-reset').on('click.zppIconColorReset', '.zappoppop-icon-color-reset', function(e) {
        e.preventDefault();
        $($(this).attr('data-target')).val('#64748b').trigger('input').trigger('change');
    });
    function hydrateIconColors() {
        var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement() : null;
        if (!el) return;
        var ok = function(c) { return /^#[0-9a-fA-F]{3,8}$/.test(c || ''); };
        $('#prop-form-icon-left-color').val(ok(el.iconLeftColor) ? el.iconLeftColor : '#64748b');
        $('#prop-form-icon-right-color').val(ok(el.iconRightColor) ? el.iconRightColor : '#64748b');
    }
    $(document).off('click.zppIconColorHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab]')
        .on('click.zppIconColorHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab]', function() {
            [30, 150, 400].forEach(function(ms) { setTimeout(hydrateIconColors, ms); });
        });
})(window, jQuery);
/* === ZAPPOPPOP_ICON_COLOR_BIND_END === */

/* === ZAPPOPPOP_SUBMIT_HYDRATE_START === */
(function(window, $) {
    'use strict';
    var Reg = window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    /* ZAPPOPPOP_SUBMIT_STYLE: hides Opacity, Background, Padding, Box Shadow, Border & Corner Radius */
    if (!document.getElementById('zappoppop-submit-style-css')) {
        var st = document.createElement('style');
        st.id = 'zappoppop-submit-style-css';
        st.appendChild(document.createTextNode(
            '#insp-tab-style.zappoppop-sb-style #insp-section-opacity,' +
            '#insp-tab-style.zappoppop-sb-style #insp-section-padding,' +
            '#insp-tab-style.zappoppop-sb-style #insp-section-border { display: none !important; }' +
            '#insp-tab-style.zappoppop-sb-style #insp-section-bg-color { display: block !important; }'
        ));
        (document.head || document.documentElement).appendChild(st);
    }
    function isSubmitType(t) { t = String(t || '').toLowerCase(); return t === 'submit' || t === 'submit_btn'; }
    function sbEl() {
        var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement() : null;
        if (!el) return null;
        return isSubmitType(el.type) ? el : false;
    }
    function toggleRows(action) {
        $('#prop-submit-canvas-wrap').toggle(action === 'next_canvas');
        $('#prop-submit-redirect-wrap').toggle(action === 'redirect');
        $('#prop-submit-confirm-wrap').toggle(action === 'default');
    }
    function hydrateSb() {
        var el = sbEl();
        $('#insp-tab-style').toggleClass('zappoppop-sb-style', !!el);
        if (!el) return;
        var act = (['default', 'next_canvas', 'redirect'].indexOf(el.submitAction) !== -1) ? el.submitAction : 'default';
        $('#prop-submit-label').val(el.content || '');
        $('#prop-submit-loading').val(el.loadingText || '');
        $('#prop-submit-action').val(act);
        $('#prop-submit-canvas').val(parseInt(el.goto_canvas, 10) || '');
        $('#prop-submit-redirect').val(el.redirectUrl || '');
        $('#prop-submit-confirm').val(el.confirmMessage || '');
        /* ZAPPOPPOP_BLOCK_EMPTY_SUBMIT: default ON when the model has no value yet */
        var sbBlock = !(el.blockEmptySubmit === false || el.blockEmptySubmit === 'false' || el.blockEmptySubmit === 0 || el.blockEmptySubmit === '0');
        $('#prop-submit-block-empty').prop('checked', sbBlock);
        $('#prop-submit-empty-msg').val(el.emptySubmitMessage || '');
        $('#prop-submit-empty-msg-wrap').toggle(sbBlock);
        toggleRows(act);
    }
    $(document).off('change.zppSbAct input.zppSbAct', '#prop-submit-action').on('change.zppSbAct input.zppSbAct', '#prop-submit-action', function() {
        toggleRows($(this).val());
    });
    $(document).off('change.zppSbBlock input.zppSbBlock', '#prop-submit-block-empty').on('change.zppSbBlock input.zppSbBlock', '#prop-submit-block-empty', function() {
        $('#prop-submit-empty-msg-wrap').toggle($(this).is(':checked'));
    });
    $(document).off('click.zppSbHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab], .zappoppop-ribbon-btn, .zappoppop-ribbon-tool')
        .on('click.zppSbHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab], .zappoppop-ribbon-btn, .zappoppop-ribbon-tool', function() {
            [30, 150, 400, 800].forEach(function(ms) { setTimeout(hydrateSb, ms); });
        });
    if (typeof Reg.hydrateCoreAndStyleFields === 'function' && !Reg._sbStyleHooked) {
        Reg._sbStyleHooked = true;
        var orig = Reg.hydrateCoreAndStyleFields;
        Reg.hydrateCoreAndStyleFields = function(el) {
            var r = orig.apply(this, arguments);
            var is = !!(el && isSubmitType(el.type));
            $('#insp-tab-style').toggleClass('zappoppop-sb-style', is);
            if (is) { setTimeout(hydrateSb, 0); }
            return r;
        };
    }
})(window, jQuery);
/* === ZAPPOPPOP_SUBMIT_HYDRATE_END === */

/* === ZAPPOPPOP_SUBMIT_DEFAULTS_START === */
(function(window, $) {
    'use strict';
    var Reg = window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    var BG = '#2563eb', FG = '#ffffff';
    function isSubmit(t) { t = String(t || '').toLowerCase(); return t === 'submit' || t === 'submit_btn'; }
    function hex(c) { return /^#[0-9a-fA-F]{3,8}$/.test(c || ''); }

    /* Default look: blue background, white text (old fallbacks #fff / #1e293b count as unset) */
    function ensureDefaults(el) {
        if (!el || !isSubmit(el.type)) return;
        var bg = String(el.bgColor || '').toLowerCase();
        if (!(el.bgCustom === true || el.bgCustom === 1 || el.bgCustom === '1' || el.bgCustom === 'true') && (!hex(bg) || bg === '#ffffff' || bg === '#fff' || el.transparentFill)) { /* ZAPPOPPOP_SUBMIT_BG_CUSTOM */
            el.bgColor = BG; el.transparentFill = false;
        }
        var fg = String(el.color || '').toLowerCase();
        if (!hex(fg) || fg === '#1e293b') { el.color = FG; }
    }
    if (typeof Reg.renderMediaElementStage === 'function' && !Reg._sbDefStage) {
        Reg._sbDefStage = true;
        var oStage = Reg.renderMediaElementStage;
        Reg.renderMediaElementStage = function(el) { ensureDefaults(el); return oStage.apply(this, arguments); };
    }
    if (typeof Reg.hydrateCoreAndStyleFields === 'function' && !Reg._sbDefHydrate) {
        Reg._sbDefHydrate = true;
        var oHy = Reg.hydrateCoreAndStyleFields;
        Reg.hydrateCoreAndStyleFields = function(el) {
            ensureDefaults(el);
            var r = oHy.apply(this, arguments);
            if (el && isSubmit(el.type)) { $('#prop-bg-color').val(el.bgColor); $('#prop-color').val(el.color); }
            return r;
        };
    }

    /* Dynamic "Next canvas" list */
    function info() {
        var C = window.ZapPopPopBuilderCore, st = (C && C.state) || {};
        var seen = {}, list = [];
        [st.canvases, st.canvasMeta].forEach(function(o) {
            if (o && typeof o === 'object') {
                Object.keys(o).forEach(function(k) {
                    var n = parseInt(k, 10);
                    if (n > 0 && !seen[n]) { seen[n] = 1; list.push(n); }
                });
            }
        });
        if (!list.length) list = [1];
        list.sort(function(a, b) { return a - b; });
        return { list: list, current: parseInt(st.currentCanvas, 10) || 1, meta: st.canvasMeta || {} };
    }
    function label(n, meta) {
        var m = meta && meta[n], nm = m && (m.name || m.title || m.label);
        /* translators: 1: canvas number, 2: canvas name */
        return nm ? wp.i18n.sprintf(wp.i18n.__('Canvas %1$d – %2$s', 'zappoppop'), n, nm) : wp.i18n.sprintf(wp.i18n.__('Canvas %d', 'zappoppop'), n);
    }
    function build(sel) {
        var $s = $('#prop-submit-canvas');
        if (!$s.length || !$s.is('select')) return;
        var i = info(), want = parseInt(sel, 10) || 0;
        var list = i.list.slice();
        var missing = want > 0 && list.indexOf(want) === -1;
        if (missing) list.push(want);
        var sig = list.join(',') + '|' + i.current + '|' + JSON.stringify(list.map(function(n) { return label(n, i.meta); }));
        if ($s.data('sig') !== sig) {
            var h = '<option value="">Select a canvas...</option>';
            list.forEach(function(n) {
                var isCur = (n === i.current);
                var txt = label(n, i.meta) + (isCur ? ' ' + wp.i18n.__('(this canvas)', 'zappoppop') : '') + ((missing && n === want) ? ' ' + wp.i18n.__('(missing)', 'zappoppop') : '');
                h += '<option value="' + n + '"' + (isCur && n !== want ? ' disabled' : '') + '>' + $('<div>').text(txt).html() + '</option>';
            });
            $s.html(h).data('sig', sig);
        }
        $s.val(want > 0 ? String(want) : '');
    }
    function sbEl() {
        var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement() : null;
        return (el && isSubmit(el.type)) ? el : null;
    }
    function hydrateCanvas() {
        var el = sbEl();
        if (!el) return;
        var want = parseInt(el.goto_canvas, 10) || 0;
        if (!want) {
            var i = info(), nxt = i.current + 1;
            if (i.list.indexOf(nxt) !== -1) { want = nxt; el.goto_canvas = nxt; el.goto_screen = nxt; }
        }
        build(want);
    }
    $(document).off('mousedown.zppSbCv focus.zppSbCv', '#prop-submit-canvas').on('mousedown.zppSbCv focus.zppSbCv', '#prop-submit-canvas', function() {
        var el = sbEl();
        if (el) { build($(this).val() || el.goto_canvas); }
    });
    $(document).off('change.zppSbCv', '#prop-submit-canvas').on('change.zppSbCv', '#prop-submit-canvas', function(e) {
        var el = sbEl(); if (!el) return;
        var v = parseInt($(this).val(), 10) || 0;
        el.goto_canvas = v; el.goto_screen = v;
        if (window.ZapPopPopBuilderCore && typeof window.ZapPopPopBuilderCore.pushHistory === 'function') { window.ZapPopPopBuilderCore.pushHistory(); }
    });
    $(document).off('click.zppSbCvHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab], .zappoppop-ribbon-btn, .zappoppop-ribbon-tool')
        .on('click.zppSbCvHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab], .zappoppop-ribbon-btn, .zappoppop-ribbon-tool', function() {
            [60, 200, 450, 900].forEach(function(ms) { setTimeout(hydrateCanvas, ms); });
        });
})(window, jQuery);
/* === ZAPPOPPOP_SUBMIT_DEFAULTS_END === */

/* === ZAPPOPPOP_SUBMIT_BG_BIND_START === */
(function(window, $) {
    'use strict';
    var Reg = window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    function sbEl() {
        var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement() : null;
        var t = el ? String(el.type || '').toLowerCase() : '';
        return (t === 'submit' || t === 'submit_btn') ? el : null;
    }
    $(document).off('input.zppSbBg change.zppSbBg', '#prop-bg-color, #prop-bg-transparent')
        .on('input.zppSbBg change.zppSbBg', '#prop-bg-color, #prop-bg-transparent', function(e) {
            var el = sbEl();
            if (!el) return;
            el.bgCustom = true;
            el.bgColor = $('#prop-bg-color').val() || el.bgColor;
            el.transparentFill = $('#prop-bg-transparent').is(':checked');
            if (typeof Reg.renderMediaElementStage === 'function') { Reg.renderMediaElementStage(el); }
            if (e.type === 'change' && window.ZapPopPopBuilderCore && typeof window.ZapPopPopBuilderCore.pushHistory === 'function') {
                window.ZapPopPopBuilderCore.pushHistory();
            }
        });
})(window, jQuery);
/* === ZAPPOPPOP_SUBMIT_BG_BIND_END === */

/* === ZAPPOPPOP_SUBMIT_ICONS_SHADOW_START === */
(function(window, $) {
    'use strict';
    var Reg = window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    if (!document.getElementById('zappoppop-submit-icons-css')) {
        var st = document.createElement('style');
        st.id = 'zappoppop-submit-icons-css';
        st.appendChild(document.createTextNode(
            '#insp-tab-style.zappoppop-sb-style #zappoppop-form-style-module{display:block!important;}' +
            '#insp-tab-style.zappoppop-sb-style #zappoppop-form-style-module > div:not(#zappoppop-form-icons-card){display:none!important;}' +
            '#insp-tab-style.zappoppop-sb-style #zappoppop-form-icons-card,' +
            '#insp-tab-style.zappoppop-sb-style #insp-section-shadow{display:block!important;}'
        ));
        (document.head || document.documentElement).appendChild(st);
    }
    function sbEl() {
        var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement() : null;
        var t = el ? String(el.type || '').toLowerCase() : '';
        return (t === 'submit' || t === 'submit_btn') ? el : null;
    }
    function fixShadow() {
        var el = sbEl(); if (!el) return;
        $('#prop-shadow-x').val(parseInt(el.shadowX, 10) || 0);
        $('#prop-shadow-y').val(parseInt(el.shadowY, 10) || 0);
        $('#prop-shadow-blur').val(parseInt(el.shadowBlur, 10) || 0);
        $('#prop-shadow-spread').val(parseInt(el.shadowSpread, 10) || 0);
        $('#prop-shadow-color').val(/^(?:#[0-9a-fA-F]{3,8}|rgba?\([^)]*\))$/.test(el.shadowColor || '') ? el.shadowColor : '#000000');
    }
    $(document).off('click.zppSbShadow', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab]')
        .on('click.zppSbShadow', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab]', function() {
            [60, 250, 600, 1000].forEach(function(ms) { setTimeout(fixShadow, ms); });
        });
    var SEL = '#prop-form-icon-left, #prop-form-icon-left-offset, #prop-form-icon-right, #prop-form-icon-right-offset, #prop-form-icon-left-color, #prop-form-icon-right-color';
    $(document).off('input.zppSbIc change.zppSbIc', SEL).on('input.zppSbIc change.zppSbIc', SEL, function() {
        var el = sbEl(); if (!el) return;
        setTimeout(function() {
            var n = function(id) { var v = parseInt($(id).val(), 10); return isNaN(v) ? 10 : v; };
            el.iconLeft = $('#prop-form-icon-left').val() || '';
            el.iconRight = $('#prop-form-icon-right').val() || '';
            el.iconLeftOffset = n('#prop-form-icon-left-offset');
            el.iconRightOffset = n('#prop-form-icon-right-offset');
            if ($('#prop-form-icon-left-color').length) { el.iconLeftColor = $('#prop-form-icon-left-color').val(); }
            if ($('#prop-form-icon-right-color').length) { el.iconRightColor = $('#prop-form-icon-right-color').val(); }
            if (typeof Reg.renderMediaElementStage === 'function') { Reg.renderMediaElementStage(el); }
        }, 0);
    });
})(window, jQuery);
/* === ZAPPOPPOP_SUBMIT_ICONS_SHADOW_END === */


/* === ZAPPOPPOP_CBGROUP_HYDRATE_START === */
(function(window, $) {
    'use strict';
    var Reg = window.ZapPopPopElementsRegistry = window.ZapPopPopElementsRegistry || {};
    function cgEl() {
        var el = (typeof Reg.resolveElement === 'function') ? Reg.resolveElement() : null;
        return (el && String(el.type || '').toLowerCase() === 'checkboxgroup') ? el : null;
    }
    function apply(el) {
        if (!el) return;
        $('[id$="-legacy"]').hide();
        $('.element-panel, .zappoppop-panel-specific').hide();
        var $p = $('#panel-elem-checkboxgroup').show();
        $p.find('.zappoppop-gp-bind').each(function() {
            var $i = $(this), k = $i.data('prop');
            if (!k) return;
            var v = el[k];
            if (v === undefined && k === 'optionsList') v = el.options || '';
            if (Array.isArray(v)) v = v.join('\n');
            if ($i.is(':checkbox')) $i.prop('checked', !!v);
            else if (v !== undefined && v !== null) $i.val(v);
        });
        $('#prop-checkboxgroup-layout').val(el.layout || 'vertical');
        if (window.__zppCheckboxRebuild) { window.__zppCheckboxRebuild(true); }
        $('#insp-tab-style').addClass('zappoppop-rd-style');
        if (!el.bgColor) { $('#prop-bg-color').val('#ffffff'); $('#prop-bg-transparent').prop('checked', true); }
    }
    if (typeof Reg.hydrateCoreAndStyleFields === 'function' && !Reg._cgHooked) {
        Reg._cgHooked = true;
        var orig = Reg.hydrateCoreAndStyleFields;
        Reg.hydrateCoreAndStyleFields = function(el) {
            var r = orig.apply(this, arguments);
            if (el && String(el.type || '').toLowerCase() === 'checkboxgroup') { apply(el); }
            return r;
        };
    }
    $(document).off('click.zppCgHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab]')
        .on('click.zppCgHydrate', '.zappoppop-canvas-item, .zappoppop-layer-item, #zappoppop-inspector-drawer [data-tab]', function() {
            [40, 160, 420].forEach(function(ms) { setTimeout(function() { var e = cgEl(); if (e) apply(e); }, ms); });
        });
})(window, jQuery);
/* === ZAPPOPPOP_CBGROUP_HYDRATE_END === */
