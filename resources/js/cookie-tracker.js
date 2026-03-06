(function () {
    'use strict';

    // ──────────────────────────────────────────────
    // Configuration — read from the script tag's data attributes
    // ──────────────────────────────────────────────

    var scriptTag = document.currentScript;
    var endpoint = scriptTag.getAttribute('data-endpoint') || '';
    var cookieDomain = scriptTag.getAttribute('data-domain') || null;
    var cookieName = scriptTag.getAttribute('data-cookie-name') || '_ck_id';
    var cookieMaxDays = parseInt(scriptTag.getAttribute('data-max-days'), 10) || 365;

    // ──────────────────────────────────────────────
    // Cookie helpers
    // ──────────────────────────────────────────────

    function getCookie(name) {
        var match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
        return match ? decodeURIComponent(match[1]) : null;
    }

    function setCookie(name, value, days) {
        var expires = new Date(Date.now() + days * 864e5).toUTCString();
        var parts = [
            name + '=' + encodeURIComponent(value),
            'expires=' + expires,
            'path=/',
            'SameSite=Lax'
        ];

        if (cookieDomain) {
            parts.push('domain=' + cookieDomain);
        }

        document.cookie = parts.join('; ');
    }

    // ──────────────────────────────────────────────
    // UUID generator (v4-style)
    // ──────────────────────────────────────────────

    function generateUUID() {
        if (typeof crypto !== 'undefined' && crypto.randomUUID) {
            return crypto.randomUUID();
        }

        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            var r = (Math.random() * 16) | 0;
            var v = c === 'x' ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    // ──────────────────────────────────────────────
    // UTM parser
    // ──────────────────────────────────────────────

    function getUtmParams() {
        var params = new URLSearchParams(window.location.search);
        var utmKeys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];
        var utm = {};

        utmKeys.forEach(function (key) {
            var val = params.get(key);
            if (val) {
                utm[key] = val;
            }
        });

        return utm;
    }

    // ──────────────────────────────────────────────
    // API helper
    // ──────────────────────────────────────────────

    function post(path, data) {
        var url = endpoint.replace(/\/+$/, '') + path;

        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(data)
        }).then(function (response) {
            if (!response.ok) {
                console.warn('[cookie-tracker] API error:', response.status);
                return null;
            }
            return response.json();
        }).catch(function (err) {
            console.warn('[cookie-tracker] Network error:', err);
            return null;
        });
    }

    // ──────────────────────────────────────────────
    // Identify — runs on page load
    // ──────────────────────────────────────────────

    function identify() {
        var cookieId = getCookie(cookieName);

        if (!cookieId) {
            cookieId = generateUUID();
            setCookie(cookieName, cookieId, cookieMaxDays);
        }

        var payload = {
            cookie_id: cookieId,
            page_url: window.location.href,
            referrer: document.referrer || null
        };

        var utm = getUtmParams();
        Object.keys(utm).forEach(function (key) {
            payload[key] = utm[key];
        });

        post('/api/track/identify', payload);
    }

    // ──────────────────────────────────────────────
    // Form tracking — listens for submit events
    // ──────────────────────────────────────────────

    function findEmailField(form) {
        // Look for input[type=email] first, then inputs with email-like names
        var emailInput = form.querySelector('input[type="email"]');
        if (emailInput) return emailInput.value;

        var inputs = form.querySelectorAll('input[type="text"], input:not([type])');
        for (var i = 0; i < inputs.length; i++) {
            var name = (inputs[i].name || '').toLowerCase();
            if (name.indexOf('email') !== -1 || name.indexOf('e-mail') !== -1) {
                return inputs[i].value;
            }
        }

        return null;
    }

    function getFormIdentifier(form) {
        return form.getAttribute('data-form-id')
            || form.getAttribute('id')
            || form.getAttribute('name')
            || null;
    }

    function trackForm(event) {
        var form = event.target;
        if (!form || form.tagName !== 'FORM') return;

        var cookieId = getCookie(cookieName);
        if (!cookieId) return;

        var email = findEmailField(form);
        var formId = getFormIdentifier(form);

        post('/api/track/form', {
            cookie_id: cookieId,
            email: email,
            form_identifier: formId,
            page_url: window.location.href
        });
    }

    // ──────────────────────────────────────────────
    // Initialize
    // ──────────────────────────────────────────────

    identify();
    document.addEventListener('submit', trackForm, true);

})();
