/* Popups Library: dismiss the "More templates (PRO)" hint (remembered per user). ES5. */
(function ($) {
    'use strict';
    var C = window.zappoppopLibPromo || {};
    $(document).on('click', '#zpp-lib-promo-dismiss', function () {
        $('#zpp-lib-promo').remove();
        $.post(C.ajax_url, { action: 'zappoppop_lib_promo_dismiss', nonce: C.nonce });
    });
})(jQuery);
