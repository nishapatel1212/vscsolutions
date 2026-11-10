/* "Pay now" is a plain link (redirects to the signed pay page), not a form
   submit — give it its own loading state so a slow redirect can't be
   double-clicked. */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const payButton = document.querySelector('[data-portal-pay-link]');

        if (!payButton) {
            return;
        }

        payButton.addEventListener('click', function () {
            payButton.classList.add('is-loading');
            payButton.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Redirecting…';
        });
    });
})();
