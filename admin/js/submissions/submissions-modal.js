(function(window, $) {
    'use strict';
    window.ZapPopPopSubmissions = window.ZapPopPopSubmissions || {};

    function escHtml(v) { return $('<div>').text(v == null ? '' : String(v)).html(); }

    /* ZPP_UPLOAD_SUBMIT: uploaded files in the lead modal (image thumbnail + click-to-enlarge viewer) */
    function zppIsFileUrl(v) { return typeof v === 'string' && /^https?:\/\/\S+$/i.test(v) && v.indexOf('/zappoppop-submissions/') > -1; }
    function zppIsImg(v) { return /\.(png|jpe?g|gif|webp|svg|avif|bmp)(\?.*)?$/i.test(v); }
    function zppFileName(url) { var n = String(url).split('?')[0].split('/').pop() || url; try { return decodeURIComponent(n); } catch (e) { return n; } }
    function zppFileNode(url) {
        var name = zppFileName(url);
        if (zppIsImg(url)) {
            var $a = $('<a href="#" class="zappoppop-sub-img-link" title="Click to enlarge"></a>').attr('data-src', url).css({ display: 'inline-block', lineHeight: 0 });
            $('<img>').attr({ src: url, alt: name }).css({ maxWidth: '100%', maxHeight: '110px', display: 'block', border: '1px solid #e2e8f0', background: '#ffffff', cursor: 'zoom-in' }).appendTo($a);
            var $cap = $('<div></div>').text(name).css({ fontSize: '11px', fontWeight: 400, color: '#64748b', marginTop: '4px', wordBreak: 'break-all' });
            return $a.add($cap);
        }
        return $('<a target="_blank" rel="noopener"></a>').attr('href', url).text(name).css({ color: '#2563eb', wordBreak: 'break-all' });
    }
    function zppCloseViewer() { $('#zappoppop-sub-lightbox').remove(); $(document).off('keydown.zppSubViewer'); }
    function zppOpenViewer(src, name) {
        zppCloseViewer();
        var $o = $('<div id="zappoppop-sub-lightbox" role="dialog" aria-modal="true" aria-label="Image preview"></div>').css({
            position: 'fixed', top: 0, left: 0, right: 0, bottom: 0, zIndex: 1000000, background: 'rgba(15,23,42,0.85)',
            display: 'flex', alignItems: 'center', justifyContent: 'center', padding: '24px', boxSizing: 'border-box', cursor: 'zoom-out'
        });
        $('<img>').attr({ src: src, alt: name }).css({ maxWidth: '92vw', maxHeight: '88vh', background: '#ffffff', boxShadow: '0 10px 40px rgba(0,0,0,0.5)' }).appendTo($o);
        $('<button type="button" aria-label="Close">\u00d7</button>').css({
            position: 'absolute', top: '16px', right: '20px', width: '36px', height: '36px', border: 'none', background: 'rgba(255,255,255,0.14)',
            color: '#ffffff', fontSize: '24px', lineHeight: '34px', cursor: 'pointer', padding: 0
        }).appendTo($o);
        $o.on('click', zppCloseViewer).appendTo(document.body);
        $(document).on('keydown.zppSubViewer', function(e) { if (e.key === 'Escape' || e.keyCode === 27) { e.stopPropagation(); zppCloseViewer(); } });
    }
    $(document).off('click.zppSubImg').on('click.zppSubImg', '.zappoppop-sub-img-link', function(e) {
        e.preventDefault();
        zppOpenViewer($(this).attr('data-src'), $(this).find('img').attr('alt') || '');
    });

    var Modal = {
        init: function() {
            this.bindInspector();
            this.bindDismissal();
            this.bindResend();
        },

        bindInspector: function() {
            $('.zappoppop-view-sub-btn').on('click', function() {
                var $btn = $(this);
                var id = $btn.data('id');
                var email = $btn.data('email');
                var popup = $btn.data('popup');
                var date = $btn.data('date');
                var country = $btn.data('country');
                var fields = $btn.data('fields') || {};

                $('#zappoppop-modal-id').text('#' + id);
                $('#zappoppop-submission-modal').attr('data-sub-id', id);
                $('#zappoppop-sub-resend-msg').text('').css('color', '#64748b');
                $('#zappoppop-sub-resend-target').val('all');
                (function() {
                    var v = window.zappoppop_vars || {};
                    var $readRow = $btn.closest('tr.zappoppop-sub-row');
                    if (v.ajax_url && id && $readRow.hasClass('is-unread')) {
                        $.post(v.ajax_url, { action: 'zappoppop_mark_submission_read', nonce: v.nonce, id: id }).done(function(res) {
                            if (res && res.success) {
                                $readRow.removeClass('is-unread');
                                $(document).trigger('zappoppop:subs-read-changed');
                            }
                        });
                    }
                })();
                $('#zappoppop-modal-email').text(email);
                $('#zappoppop-modal-meta').text(popup + ' • ' + date + ' • Country: ' + country);

                var $fieldsList = $('#zappoppop-modal-fields-list');
                $fieldsList.empty();

                var $extraList = $('#zappoppop-modal-extra-list'); /* ZPP_SUB_EXTRA */
                $extraList.empty();
                var hasExtra = false;

                var $utmList = $('#zappoppop-modal-utm-list');
                $utmList.empty();
                var hasUtm = false;
                var hasSig = false;

                /* ZPP_SUB_ORDER: popup field order first, remaining keys after */
                var order = $btn.data('order');
                var labels = $btn.data('field-labels') || {}; /* ZPP_SUB_LABELS */
                var keys = Object.keys(fields);
                if (Array.isArray(order)) {
                    keys = order.filter(function(k) { return Object.prototype.hasOwnProperty.call(fields, k); })
                        .concat(keys.filter(function(k) { return order.indexOf(k) === -1; }));
                }
                var popupKeyed = Object.keys(labels).length > 0; /* ZPP_SUB_EXTRA: labels hold exactly the popup's own fields */
                $.each(keys, function(_i, key) {
                    var val = fields[key];
                    if (key === '_name') { return; } /* ZPP_SUB_HIDE_NAME: auto copy of a popup name field, shown in the list column instead */
                    if (key === 'signature' && val && String(val).indexOf('data:image/') === 0) {
                        hasSig = true;
                        $('#zappoppop-modal-sig-img').attr('src', val);
                    } else if (key.indexOf('utm_') === 0) {
                        hasUtm = true;
                        $utmList.append('<span style="background:#e2e8f0;padding:2px 8px;border-radius:0px;"><strong>' + key + ':</strong> ' + val + '</span>');
                    } else {
                        var displayVal = Array.isArray(val) ? val.join(', ') : val;
                        if (displayVal === '' || displayVal === null || typeof displayVal === 'undefined') { displayVal = '\u2014'; } /* ZPP_SUB_ORDER2 */
                        var lbl = (labels && labels[key]) ? labels[key] : key;
                        if (lbl === key && key.charAt(0) === '_') { lbl = key.substring(1); }
                        var isExtra = popupKeyed && !Object.prototype.hasOwnProperty.call(labels, key); /* ZPP_SUB_EXTRA */
                        var $dest = isExtra ? $extraList : $fieldsList;
                        if (isExtra) { hasExtra = true; }
                        $dest.append('<div style="' + (isExtra && String(displayVal).length > 36 ? 'grid-column:1 / -1;' : '') + 'background:#f8fafc;padding:8px 12px;border-radius:0px;border:1px solid #e2e8f0;"><label style="display:block;font-size:11px;color:#64748b;font-weight:600;text-transform:uppercase;">' + escHtml(lbl) + '</label><div style="font-weight:600;font-size:13px;color:#1e293b;">' + escHtml(displayVal) + '</div></div>');
                        if (zppIsFileUrl(val)) { $dest.children().last().children().last().empty().append(zppFileNode(val)); } /* ZPP_UPLOAD_SUBMIT */
                    }
                });

                /* ZPP_SUB_COLFLOW: read top to bottom (left column first, then right) instead of left-to-right rows */
                $fieldsList.css({ display: 'block', columnCount: 2, columnGap: '12px' });
                $fieldsList.children().css({ breakInside: 'avoid', webkitColumnBreakInside: 'avoid', pageBreakInside: 'avoid', marginBottom: '12px' });
                $('#zappoppop-modal-extra-wrap').toggle(hasExtra); /* ZPP_SUB_EXTRA */
                $('#zappoppop-modal-sig-wrap').toggle(hasSig);
                $('#zappoppop-modal-utm-wrap').toggle(hasUtm);

                $('#zappoppop-submission-modal').css('display', 'flex');
            });
        },

        bindDismissal: function() {
            $('#zappoppop-sub-modal-close, #zappoppop-sub-modal-done').on('click', function() {
                $('#zappoppop-submission-modal').hide();
            });

            $('#zappoppop-submission-modal').on('click', function(e) {
                if (e.target === this) {
                    $(this).hide();
                }
            });
        },

        bindResend: function() {
            $('#zappoppop-sub-modal-resend').on('click', function() {
                var v = window.zappoppop_vars || {};
                var $btn = $(this), $msg = $('#zappoppop-sub-resend-msg');
                var id = $('#zappoppop-submission-modal').attr('data-sub-id');
                if (!v.ajax_url || !id || $btn.prop('disabled')) { return; }
                $btn.prop('disabled', true);
                $msg.css('color', '#64748b').text('Sending...');
                $.post(v.ajax_url, {
                    action: 'zappoppop_resend_notification',
                    nonce: v.nonce,
                    id: id,
                    target: $('#zappoppop-sub-resend-target').val()
                }).done(function(res) {
                    var ok = !!(res && res.success);
                    $msg.css('color', ok ? '#15803d' : '#b91c1c').text((res && res.data && res.data.message) || (ok ? 'Sent.' : 'Failed.'));
                }).fail(function(xhr) {
                    var m = xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
                    $msg.css('color', '#b91c1c').text(m || 'Request failed.');
                }).always(function() {
                    $btn.prop('disabled', false);
                });
            });
        }
    };

    window.ZapPopPopSubmissions.Modal = Modal;
})(window, jQuery);
