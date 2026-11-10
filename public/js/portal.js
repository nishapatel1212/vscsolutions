/* portal.js — shared Customer Portal JS helpers (mirrors admin.js's pattern) */

(function () {
    'use strict';

    function initMobileNavToggle() {
        const toggle = document.querySelector('[data-portal-nav-toggle]');
        const nav = document.querySelector('[data-portal-nav]');

        if (!toggle || !nav) {
            return;
        }

        toggle.addEventListener('click', function () {
            nav.classList.toggle('portal-nav-mobile-open');
            const expanded = nav.classList.contains('portal-nav-mobile-open');
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        });
    }

    function initAutoDismissAlerts() {
        document.querySelectorAll('[data-portal-alert]').forEach(function (alert) {
            setTimeout(function () {
                if (window.bootstrap && window.bootstrap.Alert) {
                    window.bootstrap.Alert.getOrCreateInstance(alert).close();
                } else {
                    alert.remove();
                }
            }, 6000);
        });
    }

    /**
     * Disables a submit button and swaps its label for a spinner on submit,
     * so a slow request (e.g. PDF generation, payment redirect) can't be
     * double-submitted by an impatient tap/click.
     */
    function initSubmitLoadingState() {
        document.querySelectorAll('form[data-portal-form]').forEach(function (form) {
            form.addEventListener('submit', function () {
                const button = form.querySelector('[data-portal-submit]');

                if (!button || button.disabled) {
                    return;
                }

                button.dataset.originalLabel = button.innerHTML;
                button.disabled = true;
                button.classList.add('is-loading');
                button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + (button.dataset.loadingText || 'Please wait…');
            });
        });
    }

    /**
     * Generic loading state for plain links that trigger a slow server
     * action (PDF generation, redirects) rather than a form submit.
     */
    function initLinkLoadingState() {
        document.querySelectorAll('[data-portal-link-loading]').forEach(function (link) {
            link.addEventListener('click', function () {
                if (link.classList.contains('is-loading')) {
                    return;
                }

                link.dataset.originalLabel = link.innerHTML;
                link.classList.add('is-loading');
                link.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>' + (link.dataset.loadingText || 'Please wait…');
            });
        });
    }

    function initPasswordToggles() {
        document.querySelectorAll('[data-portal-password-toggle]').forEach(function (toggle) {
            toggle.addEventListener('click', function () {
                const targetId = toggle.getAttribute('data-portal-password-toggle');
                const input = document.getElementById(targetId);

                if (!input) {
                    return;
                }

                const showing = input.type === 'text';
                input.type = showing ? 'password' : 'text';
                toggle.innerHTML = showing ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>';
                toggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
            });
        });
    }

    function initBackToTop() {
        const button = document.querySelector('[data-portal-back-to-top]');

        if (!button) {
            return;
        }

        button.addEventListener('click', function () {
            window.scrollTo({top: 0, behavior: 'smooth'});
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initMobileNavToggle();
        initAutoDismissAlerts();
        initSubmitLoadingState();
        initLinkLoadingState();
        initPasswordToggles();
        initBackToTop();
    });
})();
