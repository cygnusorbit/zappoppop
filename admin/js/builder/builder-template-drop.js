/**
 * ZapPopPop builder: drag & drop image upload for the Save As Template modal.
 * Uses WordPress' own async-upload.php endpoint (media library), so files are written
 * by WordPress upload functions only. Raster images only (no SVG / code).
 * Click-to-upload (wp.media) in builder-template.js is untouched.
 */
(function ($) {
    'use strict';
    var OK = { 'image/png': 1, 'image/jpeg': 1, 'image/gif': 1, 'image/webp': 1 };
    var MAX = 10 * 1024 * 1024;
    var busy = false;

    function t(s) { return (window.wp && wp.i18n && wp.i18n.__) ? wp.i18n.__(s, 'zappoppop') : s; }
    function msg(text, ok) { $('#zappoppop-tpl-msg').css('color', ok ? '#008a20' : '#b32d2e').text(text).show(); }
    function settings() {
        var s = window._wpPluploadSettings, d = s && s.defaults, mp = d && d.multipart_params;
        return (d && mp && mp._wpnonce) ? { url: d.url, nonce: mp._wpnonce } : null;
    }
    function hasFiles(e) {
        var dt = e.originalEvent && e.originalEvent.dataTransfer;
        if (!dt) { return false; }
        if (dt.types) { for (var i = 0; i < dt.types.length; i++) { if (dt.types[i] === 'Files') { return true; } } }
        return false;
    }

    function upload(file) {
        var tpl = window.ZapPopPopBuilderTemplate, cfg = settings(), $p = $('#zappoppop-tpl-prev');
        if (busy || !tpl || !file) { return; }
        if (!cfg) { msg(t('Upload is not available here. Use the Upload Image button.'), false); return; }
        if (!OK[file.type]) { msg(t('Please drop a PNG, JPG, GIF or WebP image.'), false); return; }
        if (file.size > MAX) { msg(t('Image is too large (max 10 MB).'), false); return; }
        var fd = new window.FormData();
        fd.append('name', file.name);
        fd.append('action', 'upload-attachment');
        fd.append('_wpnonce', cfg.nonce);
        fd.append('async-upload', file, file.name);
        busy = true;
        $p.addClass('is-busy');
        msg(t('Uploading...'), true);
        $.ajax({ url: cfg.url, type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json' })
            .done(function (r) {
                if (r && r.success && r.data && r.data.url) {
                    tpl.setImage(r.data.url);
                    $('#zappoppop-tpl-msg').hide().text('');
                } else {
                    msg((r && r.data && r.data.message) ? r.data.message : t('Upload failed.'), false);
                }
            })
            .fail(function () { msg(t('Upload failed.'), false); })
            .always(function () { busy = false; $p.removeClass('is-busy is-drop'); });
    }

    $(function () {
        var depth = 0, SEL = '#zappoppop-tpl-prev';
        $(document)
            .on('dragenter.zappoppopTplDrop dragover.zappoppopTplDrop', SEL, function (e) {
                if (!hasFiles(e)) { return; }
                e.preventDefault();
                if (e.type === 'dragenter') { depth++; }
                try { e.originalEvent.dataTransfer.dropEffect = 'copy'; } catch (x) {}
                $(this).addClass('is-drop');
            })
            .on('dragleave.zappoppopTplDrop', SEL, function () {
                depth = Math.max(0, depth - 1);
                if (!depth) { $(this).removeClass('is-drop'); }
            })
            .on('drop.zappoppopTplDrop', SEL, function (e) {
                if (!hasFiles(e)) { return; }
                e.preventDefault(); e.stopPropagation();
                depth = 0;
                $(this).removeClass('is-drop');
                var f = e.originalEvent.dataTransfer.files;
                if (f && f.length) { upload(f[0]); }
            });
        // A file dropped just outside the box must not navigate the builder away.
        $(document).on('dragover.zappoppopTplDrop drop.zappoppopTplDrop', '#zappoppop-modal-save-template', function (e) {
            if (hasFiles(e)) { e.preventDefault(); }
        });
    });
})(jQuery);
