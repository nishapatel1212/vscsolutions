document.addEventListener('DOMContentLoaded', function () {
    const channelSelect = document.getElementById('automation-channel');
    const smsWrap = document.getElementById('automation-sms-template-wrap');
    const emailWrap = document.getElementById('automation-email-template-wrap');

    if (!channelSelect || !smsWrap || !emailWrap) return;

    function syncTemplateFields() {
        const isSms = channelSelect.value === 'sms';
        smsWrap.style.display = isSms ? '' : 'none';
        emailWrap.style.display = isSms ? 'none' : '';
    }

    channelSelect.addEventListener('change', syncTemplateFields);
    syncTemplateFields();
});
