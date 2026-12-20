document.addEventListener('DOMContentLoaded', function () {
    const stepsWrap = document.getElementById('workflowSteps');
    const addBtn = document.getElementById('addWorkflowStep');
    const template = document.getElementById('workflowStepTemplate');

    if (!stepsWrap || !addBtn || !template) return;

    function syncChannelVisibility(row) {
        const channelSelect = row.querySelector('.step-channel');
        const smsWrap = row.querySelector('.step-sms-template-wrap');
        const emailWrap = row.querySelector('.step-email-template-wrap');
        if (!channelSelect || !smsWrap || !emailWrap) return;

        const isSms = channelSelect.value === 'sms';
        smsWrap.style.display = isSms ? '' : 'none';
        emailWrap.style.display = isSms ? 'none' : '';
    }

    function renumberSteps() {
        stepsWrap.querySelectorAll('.workflow-step-row').forEach(function (row, i) {
            const label = row.querySelector('.step-number');
            if (label) label.textContent = 'Step ' + (i + 1);
        });
    }

    stepsWrap.querySelectorAll('.workflow-step-row').forEach(syncChannelVisibility);

    stepsWrap.addEventListener('change', function (e) {
        if (e.target.classList.contains('step-channel')) {
            syncChannelVisibility(e.target.closest('.workflow-step-row'));
        }
    });

    stepsWrap.addEventListener('click', function (e) {
        const removeBtn = e.target.closest('.remove-workflow-step');
        if (!removeBtn) return;

        if (stepsWrap.querySelectorAll('.workflow-step-row').length <= 1) {
            return; // keep at least one step
        }

        removeBtn.closest('.workflow-step-row').remove();
        renumberSteps();
    });

    addBtn.addEventListener('click', function () {
        const index = stepsWrap.querySelectorAll('.workflow-step-row').length;
        const html = template.innerHTML.replace(/__INDEX__/g, index);

        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        const newRow = wrapper.firstElementChild;

        stepsWrap.appendChild(newRow);
        syncChannelVisibility(newRow);
        renumberSteps();
    });
});
