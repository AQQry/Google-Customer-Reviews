(function (config) {
    'use strict';

    delete window.tpGcrConfig;
    if (!config) {
        return;
    }

    function renderWidgets() {
        if (config.survey) {
            window.gapi.load('surveyoptin', function () {
                config.survey.merchant_id = config.merchantId;
                window.gapi.surveyoptin.render(config.survey);
            });
        }
        if (config.badge) {
            window.gapi.load('ratingbadge', function () {
                var container = document.createElement('div');
                document.body.appendChild(container);
                window.gapi.ratingbadge.render(container, {
                    merchant_id: config.merchantId,
                    position: config.badge
                });
            });
        }
    }

    window.___gcfg = window.___gcfg || {};
    window.___gcfg.lang = config.lang;
    if (window.gapi && typeof window.gapi.load === 'function') {
        renderWidgets();
        return;
    }

    window.tpGcrRunCallbacks = function () {
        delete window.tpGcrRunCallbacks;
        renderWidgets();
    };
    var platform = document.createElement('script');
    platform.src = 'https://apis.google.com/js/platform.js?onload=tpGcrRunCallbacks';
    platform.async = true;
    document.head.appendChild(platform);
})(window.tpGcrConfig);
