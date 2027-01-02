(function () {
    var MERGE_FIELDS = [
        { tag: '{{first_name}}', label: 'First name' },
        { tag: '{{company_name}}', label: 'Company name' },
        { tag: '{{email}}', label: 'Email' },
        { tag: '{{unsubscribe_url}}', label: 'Unsubscribe URL' },
    ];

    var GOLD_BUTTON_HTML = '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:16px 0;"><tr><td style="background-color:#f5a623; border-radius:4px;"><a href="#" target="_blank" style="display:inline-block; padding:12px 28px; font-family:Arial,Helvetica,sans-serif; font-size:15px; font-weight:bold; color:#0b1f4d; text-decoration:none;">Button text</a></td></tr></table>';

    tinymce.init({
        selector: '#templateBody',
        license_key: 'gpl',
        base_url: window.emailTemplateTinymceBaseUrl,
        suffix: '.min',
        height: 500,
        menubar: false,
        plugins: 'lists link image code fullscreen table emoticons autolink charmap',
        toolbar: 'undo redo | blocks | bold italic underline | forecolor backcolor | align | bullist numlist | link image insertButton | table hr | emoticons charmap | mergefield | code fullscreen',
        font_family_formats: 'Arial=arial,helvetica,sans-serif; Helvetica=helvetica,arial,sans-serif; Georgia=georgia,serif; Verdana=verdana,sans-serif',
        block_formats: 'Paragraph=p; Heading 1=h1; Heading 2=h2; Heading 3=h3',
        content_style: 'body { font-family: Arial, Helvetica, sans-serif; font-size: 14px; }',
        images_upload_url: window.emailTemplateUploadImageUrl,
        images_upload_credentials: true,
        images_upload_handler: function (blobInfo) {
            return new Promise(function (resolve, reject) {
                var formData = new FormData();
                formData.append('file', blobInfo.blob(), blobInfo.filename());
                fetch(window.emailTemplateUploadImageUrl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                }).then(function (res) { return res.json(); })
                    .then(function (json) {
                        if (!json.location) { reject('Upload failed'); return; }
                        resolve(json.location);
                    })
                    .catch(function () { reject('Upload failed'); });
            });
        },
        setup: function (editor) {
            editor.ui.registry.addButton('insertButton', {
                icon: 'embed',
                tooltip: 'Insert button',
                onAction: function () {
                    editor.insertContent(GOLD_BUTTON_HTML);
                },
            });

            editor.ui.registry.addMenuButton('mergefield', {
                text: 'Insert field',
                fetch: function (callback) {
                    var items = MERGE_FIELDS.map(function (field) {
                        return {
                            type: 'menuitem',
                            text: field.label + ' (' + field.tag + ')',
                            onAction: function () {
                                editor.insertContent(field.tag);
                            },
                        };
                    });
                    callback(items);
                },
            });
        },
    });

    function getEditorContent() {
        var editor = tinymce.get('templateBody');
        return editor ? editor.getContent() : document.getElementById('templateBody').value;
    }

    function csrfHeaders() {
        var token = document.querySelector('meta[name="csrf-token"]');
        return {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token ? token.content : '',
            'X-Requested-With': 'XMLHttpRequest',
        };
    }

    // Presets (create page only)
    document.querySelectorAll('.preset-card').forEach(function (card) {
        card.addEventListener('click', function () {
            document.querySelectorAll('.preset-card').forEach(function (c) { c.classList.remove('selected'); });
            card.classList.add('selected');

            var key = card.getAttribute('data-preset');
            var presets = window.emailTemplatePresets || {};

            if (key === 'blank') {
                var subjectField = document.getElementById('templateSubject');
                if (subjectField) subjectField.value = '';
                var editor = tinymce.get('templateBody');
                if (editor) editor.setContent('');
                return;
            }

            var preset = presets[key];
            if (!preset) return;

            var subjectField = document.getElementById('templateSubject');
            if (subjectField) subjectField.value = preset.subject || '';

            var editor = tinymce.get('templateBody');
            if (editor) editor.setContent(preset.body || '');
        });
    });

    // Preview modal
    var previewModalEl = document.getElementById('templatePreviewModal');
    var previewModal = previewModalEl ? new bootstrap.Modal(previewModalEl) : null;

    var previewBtn = document.getElementById('previewBtn');
    if (previewBtn) {
        previewBtn.addEventListener('click', function () {
            var subject = document.getElementById('templateSubject') ? document.getElementById('templateSubject').value : '';
            var body = getEditorContent();

            fetch(window.emailTemplatePreviewUrl, {
                method: 'POST',
                headers: csrfHeaders(),
                body: JSON.stringify({ subject: subject, body: body }),
            }).then(function (res) { return res.json(); })
                .then(function (json) {
                    document.getElementById('previewSubjectLine').textContent = 'Subject: ' + json.subject;
                    var frame = document.getElementById('previewFrame');
                    frame.srcdoc = json.html;
                    previewModal.show();
                });
        });
    }

    var previewDesktopBtn = document.getElementById('previewDesktopBtn');
    var previewMobileBtn = document.getElementById('previewMobileBtn');
    var previewFrameWrap = document.getElementById('previewFrameWrap');
    if (previewDesktopBtn && previewMobileBtn && previewFrameWrap) {
        previewDesktopBtn.addEventListener('click', function () {
            previewFrameWrap.style.width = '650px';
            previewDesktopBtn.classList.add('active');
            previewMobileBtn.classList.remove('active');
        });
        previewMobileBtn.addEventListener('click', function () {
            previewFrameWrap.style.width = '375px';
            previewMobileBtn.classList.add('active');
            previewDesktopBtn.classList.remove('active');
        });
    }

    // Send test modal
    var sendTestModalEl = document.getElementById('sendTestModal');
    var sendTestModal = sendTestModalEl ? new bootstrap.Modal(sendTestModalEl) : null;

    var sendTestBtn = document.getElementById('sendTestBtn');
    if (sendTestBtn) {
        sendTestBtn.addEventListener('click', function () {
            document.getElementById('sendTestStatus').textContent = '';
            sendTestModal.show();
        });
    }

    var sendTestConfirmBtn = document.getElementById('sendTestConfirmBtn');
    if (sendTestConfirmBtn) {
        sendTestConfirmBtn.addEventListener('click', function () {
            var email = document.getElementById('sendTestEmail').value;
            var statusEl = document.getElementById('sendTestStatus');
            if (!email) {
                statusEl.textContent = 'Enter an email address.';
                return;
            }

            var subject = document.getElementById('templateSubject') ? document.getElementById('templateSubject').value : '';
            var body = getEditorContent();

            statusEl.textContent = 'Sending...';
            fetch(window.emailTemplateSendTestUrl, {
                method: 'POST',
                headers: csrfHeaders(),
                body: JSON.stringify({ subject: subject, body: body, email: email }),
            }).then(function (res) { return res.json(); })
                .then(function (json) {
                    statusEl.textContent = json.success ? 'Test email queued.' : 'Failed to send test email.';
                })
                .catch(function () {
                    statusEl.textContent = 'Failed to send test email.';
                });
        });
    }
})();
