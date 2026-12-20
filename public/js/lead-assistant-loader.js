/**
 * lead-assistant-loader.js
 * -------------------------------------------------------------
 * The one script tag the marketing site actually embeds, at a fixed URL:
 *
 *   <script src="https://CRM-DOMAIN/js/lead-assistant-loader.js"
 *           data-api="https://CRM-DOMAIN/api"
 *           data-mode="live"
 *           data-offset-bottom="96"
 *           defer></script>
 *
 * This file itself changes rarely (it has no widget logic — see "Bumping
 * the loader itself" in DEPLOYMENT.md for that case), so the browser is
 * fine caching it normally. What it fixes is the *real* widget files
 * (lead-assistant-widget.js / .css), which are what actually changes on
 * every widget release: embedding them directly at a fixed URL means a
 * visitor's browser can keep serving a stale copy after a deploy forever.
 *
 * Instead, this loader fetches GET /api/chat/config first, reads
 * `widget_version` from it (see ChatService::widgetVersion() — the newer
 * of the widget JS/CSS files' own mtimes, no manual bump needed on a
 * normal deploy), and injects:
 *
 *   <link rel="stylesheet" href=".../lead-assistant-widget.css?v=VERSION">
 *   <script src=".../lead-assistant-widget.js?v=VERSION" data-api="..." ...>
 *
 * carrying this tag's own data-api/data-mode/data-offset-bottom straight
 * through, so lead-assistant-widget.js's existing auto-init (reading its
 * own currentScript's data attributes) needs no changes.
 *
 * If /api/chat/config can't be reached, falls back to loading the widget
 * unversioned rather than not loading it at all — a visitor seeing a
 * possibly-stale widget beats seeing none.
 */
(function (window, document) {
    'use strict';

    var currentScript = document.currentScript;
    if (!currentScript) return;

    var apiBase = currentScript.getAttribute('data-api');
    if (!apiBase) return;

    var mode = currentScript.getAttribute('data-mode') || 'live';
    var offsetBottom = currentScript.getAttribute('data-offset-bottom') || '96';

    // Derive the CRM origin (where lead-assistant-widget.js/.css live)
    // from data-api, which is always "<crm-origin>/api".
    var crmBase = apiBase.replace(/\/api\/?$/, '');

    function injectWidget(version) {
        var suffix = version ? '?v=' + encodeURIComponent(version) : '';

        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = crmBase + '/css/lead-assistant-widget.css' + suffix;
        document.head.appendChild(link);

        var script = document.createElement('script');
        script.src = crmBase + '/js/lead-assistant-widget.js' + suffix;
        script.setAttribute('data-api', apiBase);
        script.setAttribute('data-mode', mode);
        script.setAttribute('data-offset-bottom', offsetBottom);
        script.defer = true;
        document.body.appendChild(script);
    }

    fetch(apiBase + '/chat/config', { headers: { Accept: 'application/json' } })
        .then(function (res) { return res.json(); })
        .then(function (config) {
            injectWidget(config && config.widget_version);
        })
        .catch(function () {
            injectWidget(null);
        });
})(window, document);
