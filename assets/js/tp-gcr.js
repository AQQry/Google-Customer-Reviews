(function (config) {
    'use strict';

    delete window.tpGcrConfig;
    if (!config) {
        return;
    }

    var sources = config.consent || [];

    function diagnostic(code) {
        if (config.debug && window.console) {
            window.console.warn('[TP GCR] ' + code);
        }
    }

    function cookieYesAllowed(value) {
        var seen = new Set();
        var valid = value.split(',').every(function (entry) {
            var name = entry.split(':', 1)[0];
            if (!['action', 'advertisement', 'consent'].includes(name)) {
                return true;
            }
            if (seen.has(name) || entry !== name + ':yes') {
                return false;
            }
            seen.add(name);
            return true;
        });
        return valid && seen.has('consent') && seen.has('advertisement');
    }

    // A cached page may predate the visitor's choice. Check every matching cookie.
    function allowed() {
        try {
            var complianz = false;
            var cookieYes = false;
            for (var entry of document.cookie.split(';')) {
                var item = entry.trim();
                if (item.startsWith('cmplz_marketing=')) {
                    if (decodeURIComponent(item.slice('cmplz_marketing='.length)) !== 'allow') {
                        return false;
                    }
                    complianz = true;
                } else if (item.startsWith('cookieyes-consent=')) {
                    if (!cookieYesAllowed(decodeURIComponent(item.slice('cookieyes-consent='.length)))) {
                        return false;
                    }
                    cookieYes = true;
                }
            }
            return sources.every(function (source) {
                if (source === 'wp') {
                    if (window.waitfor_consent_hook && !window.wp_consent_type) {
                        return false;
                    }
                    return typeof window.wp_has_consent === 'function' && window.wp_has_consent('marketing') === true;
                }
                return source === 'complianz' ? complianz : source === 'cookieyes' && cookieYes;
            });
        } catch (error) {
            diagnostic('consent_unavailable');
            return false;
        }
    }

    function acknowledge() {
        if (!config.receipt || !window.fetch) {
            return;
        }
        var body = new URLSearchParams({
            action: 'tp_gcr_rendered',
            order: config.receipt.order,
            nonce: config.receipt.nonce
        });
        window.fetch(config.receipt.url, {
            method: 'POST', credentials: 'same-origin', mode: 'same-origin', keepalive: true, body: body
        }).then(function (response) {
            return response.ok ? response.json() : null;
        }).then(function (result) {
            if (!result || result.success !== true) {
                diagnostic('receipt_failed');
            }
        }).catch(function () { diagnostic('receipt_failed'); });
    }

    function loadBadge() {
        if (document.getElementById('merchantWidgetScript')) {
            diagnostic('duplicate_badge');
            return;
        }
        var widget = document.createElement('script');
        widget.id = 'merchantWidgetScript';
        widget.src = 'https://www.gstatic.com/shopping/merchant/merchantwidget.js';
        widget.async = true;
        widget.addEventListener('error', function () { diagnostic('badge_load_failed'); });
        widget.addEventListener('load', function () {
            if (!allowed()) {
                return;
            }
            try {
                window.merchantwidget.start({ merchant_id: config.merchantId, position: config.badge });
            } catch (error) {
                diagnostic('badge_start_failed');
            }
        });
        document.head.appendChild(widget);
    }

    function renderSurvey() {
        if (!allowed()) {
            return;
        }
        try {
            window.gapi.load('surveyoptin', function () {
                if (!allowed() || window.tpGcrRendered) {
                    return;
                }
                try {
                    config.survey.merchant_id = config.merchantId;
                    window.gapi.surveyoptin.render(config.survey);
                    window.tpGcrRendered = true;
                    acknowledge();
                } catch (error) {
                    diagnostic('survey_render_failed');
                }
            });
        } catch (error) {
            diagnostic('survey_module_failed');
        }
    }

    function start() {
        if (!allowed()) {
            diagnostic('consent_blocked');
            return;
        }
        if (config.badge) {
            loadBadge();
        }
        if (!config.survey) {
            return;
        }
        if (window.tpGcrRendered || window.tpGcrRunCallbacks || typeof window.renderOptIn === 'function') {
            diagnostic('duplicate_survey');
            return;
        }
        if (config.lang) {
            window.___gcfg = window.___gcfg || {};
            window.___gcfg.lang = config.lang;
        }
        if (window.gapi && typeof window.gapi.load === 'function') {
            renderSurvey();
            return;
        }
        window.tpGcrRunCallbacks = function () {
            delete window.tpGcrRunCallbacks;
            renderSurvey();
        };
        var platform = document.createElement('script');
        platform.src = 'https://apis.google.com/js/platform.js?onload=tpGcrRunCallbacks';
        platform.async = true;
        platform.addEventListener('error', function () {
            delete window.tpGcrRunCallbacks;
            diagnostic('survey_load_failed');
        });
        document.head.appendChild(platform);
    }

    if (sources.includes('wp') && window.waitfor_consent_hook && !window.wp_consent_type) {
        document.addEventListener('wp_consent_type_defined', start, { once: true });
    } else {
        start();
    }
})(window.tpGcrConfig);
