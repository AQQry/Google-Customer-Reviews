(function (config) {
    'use strict';

    delete window.tpGcrConfig;
    if (!config) {
        return;
    }

    // The store widget is independent of the survey API and receives no order data.
    if (config.badge && !document.getElementById('merchantWidgetScript')) {
        var widget = document.createElement('script');
        widget.id = 'merchantWidgetScript';
        widget.src = 'https://www.gstatic.com/shopping/merchant/merchantwidget.js';
        widget.async = true;
        widget.addEventListener('load', function () {
            if (window.merchantwidget && typeof window.merchantwidget.start === 'function') {
                window.merchantwidget.start({
                    merchant_id: config.merchantId,
                    position: config.badge
                });
            }
        });
        document.head.appendChild(widget);
    }

    if (!config.survey) {
        return;
    }

    function renderSurvey() {
        window.gapi.load('surveyoptin', function () {
            config.survey.merchant_id = config.merchantId;
            window.gapi.surveyoptin.render(config.survey);
        });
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
    document.head.appendChild(platform);
})(window.tpGcrConfig);
