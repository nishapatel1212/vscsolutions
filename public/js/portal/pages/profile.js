/* Client-side "passwords match" hint on the change-password form — purely
   cosmetic, the server still validates with the `confirmed` rule. */

(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const password = document.getElementById('portal-new-password');
        const confirmation = document.getElementById('portal-new-password-confirmation');
        const hint = document.getElementById('portal-password-match-hint');

        if (!password || !confirmation || !hint) {
            return;
        }

        function check() {
            if (!confirmation.value) {
                hint.textContent = '';
                return;
            }

            hint.textContent = password.value === confirmation.value ? '' : 'Passwords do not match yet.';
        }

        password.addEventListener('input', check);
        confirmation.addEventListener('input', check);
    });
})();
