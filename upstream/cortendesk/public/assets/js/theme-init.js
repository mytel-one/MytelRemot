/**
 * MyTel Remote early shell state. Loaded synchronously in <head>, before any
 * stylesheet paints, so the page never flashes the wrong theme or sidebar
 * width on load. Plain script, no build step.
 *
 * Theme (issue #94): signed-in pages carry the user's saved choice in
 * data-rd-theme-pref (dark, light or system), rendered by the server. Pages
 * without it, such as the sign-in page, use the last choice made in this
 * browser (localStorage "rd-theme"). "system" follows prefers-color-scheme.
 *
 * Sidebar: the width class depends only on the viewport (see shell.js).
 *
 * The browser's own UI (address bar on Android, tab strip on desktop) is
 * painted in the colour of the theme, so the theme-color meta is kept in
 * step with data-bs-theme — here before the first paint, and afterwards
 * whenever a control on the page changes the attribute.
 */
(function () {
    'use strict';

    var html = document.documentElement;

    /** Only these two values are ever written to the theme attribute. */
    var THEMES = { light: '#f2f6fb', dark: '#020914' };

    var pref = html.getAttribute('data-rd-theme-pref');

    try {
        if (pref) {
            // Keep this browser's sign-in page in step with the account.
            window.localStorage.setItem('rd-theme', pref);
        } else {
            pref = window.localStorage.getItem('rd-theme');
        }
    } catch (e) {
        // Storage blocked: the server-rendered theme still applies.
    }

    if (pref === 'system') {
        pref = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
    }
    if (pref === 'light' || pref === 'dark') {
        html.setAttribute('data-bs-theme', pref);
    }

    var theme = html.getAttribute('data-bs-theme');
    if (theme !== 'light' && theme !== 'dark') {
        html.setAttribute('data-bs-theme', 'dark');
        theme = 'dark';
    }

    /** The browser UI follows the page: dark navy in the dark theme, the
        light page colour in the light one. Only a meta tagged
        data-mytel-theme is touched, so the client page keeps its own. */
    function syncThemeColor() {
        var meta = document.querySelector('meta[name="theme-color"][data-mytel-theme]');
        if (meta) {
            meta.setAttribute('content', THEMES[html.getAttribute('data-bs-theme')] || THEMES.dark);
        }
    }

    syncThemeColor();

    if (window.MutationObserver) {
        new window.MutationObserver(syncThemeColor).observe(html, {
            attributes: true,
            attributeFilter: ['data-bs-theme'],
        });
    } else {
        // Without MutationObserver the toggle still works; only the browser
        // UI keeps the colour it started with.
        document.addEventListener('click', function () {
            window.setTimeout(syncThemeColor, 0);
        });
    }

    var width = window.innerWidth;
    html.setAttribute('data-rd-sidebar', width < 768 ? 'offcanvas' : (width <= 1140 ? 'condensed' : 'expanded'));
})();
