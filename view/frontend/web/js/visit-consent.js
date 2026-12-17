define([], function () {
    'use strict';

    return function (config) {
        if (!window.fetch) {
            return;
        }

        var desired = null;
        var synced = null;
        var inFlight = false;
        var retryTimer = null;
        var delay = 1000;
        var visitStarted = false;

        function post(url, fields) {
            var key = document.cookie.match(/(?:^|;\s*)form_key=([^;]+)/);
            var formKey = key ? key[1] : window.FORM_KEY;
            if (!formKey) {
                return Promise.reject(new Error('Magento form key unavailable'));
            }
            fields.form_key = formKey;
            return window.fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new URLSearchParams(fields)
            });
        }

        function recordVisit() {
            var visit = document.querySelector('[data-kiliba-consent-visit]');
            if (!visit || visitStarted) {
                return;
            }
            visitStarted = true;
            post(config.visitUrl, {
                url: window.location.href,
                productId: visit.dataset.productId,
                categoryId: visit.dataset.categoryId
            }).catch(function () {
                // Tracking must never interrupt navigation.
            });
        }

        function flush() {
            if (inFlight || retryTimer !== null || desired === synced) {
                return;
            }
            var choice = desired;
            inFlight = true;
            post(config.consentUrl, {
                vendor: config.vendor,
                choice: choice ? 'accepted' : 'refused'
            }).then(function (response) {
                if (response.status >= 500 || response.status === 429) {
                    throw new Error('Consent sync unavailable');
                }
                if (!response.ok) {
                    synced = choice; // A rejected configuration cannot authorize tracking.
                    return;
                }
                return response.json().then(function (data) {
                    synced = choice;
                    delay = 1000;
                    if (choice && desired && data.accepted === true) {
                        recordVisit();
                    }
                });
            }).catch(function () {
                // The response may have been lost after Magento applied the choice.
                synced = null;
                if (desired === choice) {
                    retryTimer = window.setTimeout(function () {
                        retryTimer = null;
                        flush();
                    }, delay);
                    delay = Math.min(delay * 2, 60000);
                }
            }).then(function () {
                inFlight = false;
                flush();
            });
        }

        window._axcb = window._axcb || [];
        window._axcb.push(function (sdk) {
            sdk.on('cookies:complete', function (choices) {
                var choice = !!choices && Object.prototype.hasOwnProperty.call(choices, config.vendor)
                    && choices[config.vendor] === true;
                if (choice !== desired && retryTimer !== null) {
                    window.clearTimeout(retryTimer);
                    retryTimer = null;
                }
                desired = choice;
                flush();
            });
        });
    };
});
