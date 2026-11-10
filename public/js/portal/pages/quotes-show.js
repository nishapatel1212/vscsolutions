/* Bootstrap confirmation modal wiring for the quote Accept/Decline buttons
   (replaces a browser confirm() dialog). */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-portal-confirm-submit]').forEach(function (button) {
            button.addEventListener('click', function () {
                const modalEl = document.getElementById(button.getAttribute('data-portal-confirm-submit'));

                if (!modalEl || !window.bootstrap) {
                    return;
                }

                const modal = new window.bootstrap.Modal(modalEl);
                const confirmBtn = modalEl.querySelector('[data-portal-confirm-ok]');
                const form = document.getElementById(button.getAttribute('data-portal-confirm-form'));

                if (confirmBtn && form) {
                    confirmBtn.onclick = function () {
                        modal.hide();
                        form.submit();
                    };
                }

                modal.show();
            });
        });
    });
})();
