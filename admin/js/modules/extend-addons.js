/**
 * ZapPopPop Extend page: install add-ons without leaving the page. ZAPPOPPOP_ADDONS_INPLACE
 * Install = WordPress's own installer (wp.updates.installPlugin, the same code as Plugins > Add New).
 * Activate / Deactivate are plain WordPress links to the Plugins screen: ZapPopPop never activates, deactivates or deletes another plugin.
 * Progressive enhancement: if anything is missing or fails, the button's normal WordPress link still works.
 * ES5 only (Chrome, Safari, Firefox, Edge).
 */
(function ($) {
    'use strict';

    var M = window.ZapPopPopModules;
    var A = window.zappoppop_addons_vars || {};
    if (!M) { return; }

    function t(key, fallback) { return (A.i18n && A.i18n[key]) ? A.i18n[key] : fallback; }

    $(function () {
        var $wrap = $('.zpp-ext-addons');
        var $notice = $('#zpp-ext-notice');
        if (!$wrap.length) { return; }

        function card(el) { return $(el).closest('.zpp-ext-item'); }

        function busy($b, on, label) {
            if (on) {
                $b.data('zppLabel', $b.text()).data('zppBusy', true).addClass('disabled').attr('aria-disabled', 'true').text(label);
            } else {
                $b.data('zppBusy', false).removeClass('disabled').removeAttr('aria-disabled');
                if ($b.data('zppLabel')) { $b.text($b.data('zppLabel')); }
            }
        }

        function pill($c, text, cls) {
            $c.find('.zpp-mod-pill.is-ok, .zpp-mod-pill.is-warn, .zpp-mod-pill.is-lock').first()
                .removeClass('is-ok is-warn is-lock').addClass(cls).text(text);
        }

        function fail($b, message) {
            busy($b, false);
            M.notice($notice, 'error', message || t('failed', 'Something went wrong. Please try again.'), { href: $b.attr('href'), text: t('native', 'Use the WordPress Plugins screen') });
        }

        $wrap.on('click', 'a[data-zpp-act="install"]', function (e) {
            var $b = $(this);
            if (!window.wp || !window.wp.updates || typeof window.wp.updates.installPlugin !== 'function') { return; }
            e.preventDefault();
            if ($b.data('zppBusy')) { return; }
            var $c = card(this);
            busy($b, true, t('installing', 'Installing…'));
            window.wp.updates.installPlugin({
                slug: String($c.data('addon')),
                success: function () { /* installed only: after the reload the card shows WordPress's own Activate link */
                    pill($c, t('inactive', 'Inactive'), 'is-warn');
                    M.notice($notice, 'success', t('installed', 'Add-on installed. Click Activate to turn it on.'));
                    window.setTimeout(function () { window.location.reload(); }, 900);
                },
                error: function (r) { fail($b, r && r.errorMessage ? r.errorMessage : ''); }
            });
        });

        /* ZAPPOPPOP_ADDON_FLOW_V2: module Install / Restore (plugin active, module not installed) */
        $wrap.on('click', 'button[data-zpp-mod-act="install"]', function () {
            var $b = $(this);
            var $c = card(this);
            if ($b.data('zppBusy')) { return; }
            $b.data('zppBusy', true).prop('disabled', true);
            M.act('install', { slug: String($b.data('zppModSlug')), name: String($b.data('zppModName') || '') }, {
                busy: function (on) { $c.toggleClass('is-busy', on); },
                done: function (r) {
                    if (!r.ok) {
                        $b.data('zppBusy', false).prop('disabled', false);
                        M.notice($notice, 'error', r.message || t('failed', 'Something went wrong. Please try again.'));
                        return;
                    }
                    M.notice($notice, 'success', (r.data && r.data.message) ? r.data.message : t('moduleInstalled', 'Module installed. Reloading…'));
                    window.setTimeout(function () { window.location.reload(); }, 900);
                }
            });
        });

    });
})(jQuery);
