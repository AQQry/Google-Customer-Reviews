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

    function cookie(name) {
        var prefix = name + '=';
        var value = document.cookie.split(';').map(function (item) {
            return item.trim();
        }).find(function (item) {
            return item.indexOf(prefix) === 0;
        });
        return value ? decodeURIComponent(value.slice(prefix.length)) : '';
    }

    // Recheck in the browser in case the page was cached or consent changed during loading.
    function allowed() {
        try {
            return sources.every(function (source) {
                if (source === 'wp') {
                    return typeof window.wp_has_consent === 'function' && window.wp_has_consent('marketing') === true;
                }
                if (source === 'complianz') {
                    return cookie('cmplz_marketing') === 'allow';
                }
                return source === 'cookieyes' && cookie('cookieyes-consent').split(',').includes('advertisement:yes');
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
            if (!response.ok) {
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

    if (sources.includes('wp') && window.waitfor_consent_hook && typeof window.wp_consent_type === 'undefined') {
        document.addEventListener('wp_consent_type_defined', start, { once: true });
    } else {
        start();
    }
})(window.tpGcrConfig);
