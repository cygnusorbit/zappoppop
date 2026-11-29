/* Popups Library: dismiss the "Generate with AI (PRO)" hint (remembered per user). */
(function ($) {
    'use strict';
    var C = window.zappoppopLibAi || {};
    $(document).on('click', '#zpp-ai-pro-dismiss', function () {
        $('#zpp-ai-pro-hint').remove();
        $.post(C.ajax_url, { action: 'zappoppop_ai_dismiss_pro', nonce: C.nonce });
    });
})(jQuery);
