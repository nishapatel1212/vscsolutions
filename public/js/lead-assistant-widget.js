/**
 * lead-assistant-widget.js
 * -------------------------------------------------------------
 * A rule-based (no LLM) scripted lead-capture assistant — a fixed Q&A
 * flow, not free-text NLU. Collects name, a contact method (phone or
 * email), and a free-text job description, then POSTs to the existing
 * public POST /api/leads endpoint (see App\Http\Controllers\LeadController)
 * which classifies the job type server-side via job_classifier.py, exactly
 * like the plain contact form already does.
 *
 * Embed with:
 *   <link rel="stylesheet" href="https://your-app-domain/css/lead-assistant-widget.css">
 *   <script src="https://your-app-domain/js/lead-assistant-widget.js"></script>
 *   <script>
 *     LeadAssistantWidget.init({
 *       apiUrl: 'https://your-app-domain/api/leads',
 *       source: 'lead_assistant_widget' // optional override
 *     });
 *   </script>
 *
 * Vanilla JS, no jQuery dependency — the embedding site may not load it.
 */
(function (window, document) {
    'use strict';

    var STEPS = ['name', 'contact_method', 'contact_value', 'message', 'submitting', 'done'];

    function LeadAssistantWidget(options) {
        this.apiUrl = options.apiUrl;
        this.source = options.source || 'lead_assistant_widget';
        this.answers = { name: '', contact_method: '', phone: '', email: '', message: '' };
        this.stepIndex = 0;

        this._buildDom();
    }

    LeadAssistantWidget.prototype._buildDom = function () {
        var root = document.createElement('div');
        root.className = 'lea-widget';

        root.innerHTML =
            '<button type="button" class="lea-launcher" aria-label="Chat with us">' +
                '<span class="lea-launcher-icon">\uD83D\uDCAC</span>' +
            '</button>' +
            '<div class="lea-panel">' +
                '<div class="lea-header">' +
                    '<strong>Get a quote</strong>' +
                    '<button type="button" class="lea-close" aria-label="Close">&times;</button>' +
                '</div>' +
                '<div class="lea-body"></div>' +
            '</div>';

        document.body.appendChild(root);

        this.root = root;
        this.body = root.querySelector('.lea-body');

        var self = this;
        root.querySelector('.lea-launcher').addEventListener('click', function () {
            self.root.classList.toggle('lea-open');
            if (self.root.classList.contains('lea-open') && self.stepIndex === 0 && !self.body.innerHTML) {
                self._render();
            }
        });
        root.querySelector('.lea-close').addEventListener('click', function () {
            self.root.classList.remove('lea-open');
        });
    };

    LeadAssistantWidget.prototype._render = function () {
        var step = STEPS[this.stepIndex];
        this.body.innerHTML = '';

        if (step === 'name') {
            this._renderTextStep('What\'s your name?', 'name', 'text', 'Your name');
        } else if (step === 'contact_method') {
            this._renderContactMethodStep();
        } else if (step === 'contact_value') {
            this._renderContactValueStep();
        } else if (step === 'message') {
            this._renderMessageStep();
        } else if (step === 'submitting') {
            this._submit();
        }
    };

    LeadAssistantWidget.prototype._renderTextStep = function (question, field, type, placeholder) {
        var self = this;
        var q = document.createElement('p');
        q.className = 'lea-question';
        q.textContent = question;

        var input = document.createElement('input');
        input.type = type;
        input.className = 'lea-input';
        input.placeholder = placeholder;
        input.value = this.answers[field] || '';

        var error = document.createElement('div');
        error.className = 'lea-error';
        error.style.display = 'none';

        var actions = document.createElement('div');
        actions.className = 'lea-actions';
        var next = document.createElement('button');
        next.type = 'button';
        next.className = 'lea-btn-primary';
        next.textContent = 'Next';
        actions.appendChild(next);

        this.body.appendChild(q);
        this.body.appendChild(input);
        this.body.appendChild(error);
        this.body.appendChild(actions);

        input.focus();

        function submit() {
            var val = input.value.trim();
            if (!val) {
                error.textContent = 'This is required.';
                error.style.display = '';
                return;
            }
            self.answers[field] = val;
            self.stepIndex++;
            self._render();
        }

        next.addEventListener('click', submit);
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') submit();
        });
    };

    LeadAssistantWidget.prototype._renderContactMethodStep = function () {
        var self = this;
        var q = document.createElement('p');
        q.className = 'lea-question';
        q.textContent = 'Best way to reach you, ' + this.answers.name + '?';

        var row = document.createElement('div');
        row.className = 'lea-choice-row';

        ['Phone', 'Email'].forEach(function (label) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'lea-choice-btn';
            btn.textContent = label;
            btn.addEventListener('click', function () {
                self.answers.contact_method = label.toLowerCase();
                self.stepIndex++;
                self._render();
            });
            row.appendChild(btn);
        });

        this.body.appendChild(q);
        this.body.appendChild(row);
    };

    LeadAssistantWidget.prototype._renderContactValueStep = function () {
        var byPhone = this.answers.contact_method === 'phone';
        var field = byPhone ? 'phone' : 'email';
        var question = byPhone ? 'What\'s your phone number?' : 'What\'s your email address?';
        var type = byPhone ? 'tel' : 'email';
        var placeholder = byPhone ? '04xx xxx xxx' : 'you@example.com';

        this._renderTextStep(question, field, type, placeholder);
    };

    LeadAssistantWidget.prototype._renderMessageStep = function () {
        var self = this;
        var q = document.createElement('p');
        q.className = 'lea-question';
        q.textContent = 'What can we help with?';

        var textarea = document.createElement('textarea');
        textarea.className = 'lea-textarea';
        textarea.placeholder = 'Briefly describe the job...';
        textarea.value = this.answers.message || '';

        // Honeypot — hidden field real visitors never fill in; a bot that
        // auto-fills every field trips this (matches LeadController::store).
        var honeypot = document.createElement('input');
        honeypot.type = 'text';
        honeypot.name = 'website';
        honeypot.className = 'lea-hp';
        honeypot.tabIndex = -1;
        honeypot.autocomplete = 'off';

        var error = document.createElement('div');
        error.className = 'lea-error';
        error.style.display = 'none';

        var actions = document.createElement('div');
        actions.className = 'lea-actions';
        var submitBtn = document.createElement('button');
        submitBtn.type = 'button';
        submitBtn.className = 'lea-btn-primary';
        submitBtn.textContent = 'Send';
        actions.appendChild(submitBtn);

        this.body.appendChild(q);
        this.body.appendChild(textarea);
        this.body.appendChild(honeypot);
        this.body.appendChild(error);
        this.body.appendChild(actions);

        textarea.focus();

        submitBtn.addEventListener('click', function () {
            var val = textarea.value.trim();
            if (!val) {
                error.textContent = 'Please describe what you need.';
                error.style.display = '';
                return;
            }
            self.answers.message = val;
            self.answers._honeypot = honeypot.value;
            self.stepIndex++;
            self._render();
        });
    };

    LeadAssistantWidget.prototype._submit = function () {
        var self = this;
        this.body.innerHTML = '<p class="lea-question">Sending...</p>';

        var payload = {
            name: this.answers.name,
            phone: this.answers.phone || '',
            email: this.answers.email || '',
            message: this.answers.message,
            source: this.source,
            website: this.answers._honeypot || ''
        };

        fetch(this.apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
            .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
            .then(function (result) {
                self.stepIndex++;
                if (result.ok && result.data.success) {
                    self._renderSuccess(result.data.message);
                } else {
                    self._renderFailure();
                }
            })
            .catch(function () {
                self.stepIndex++;
                self._renderFailure();
            });
    };

    LeadAssistantWidget.prototype._renderSuccess = function (message) {
        this.body.innerHTML = '<div class="lea-success"><p>' + this._escape(message) + '</p></div>';
    };

    LeadAssistantWidget.prototype._renderFailure = function () {
        this.body.innerHTML = '<div class="lea-fail"><p>Something went wrong sending your message. Please try again shortly, or contact us directly.</p></div>';
    };

    LeadAssistantWidget.prototype._escape = function (str) {
        var div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    };

    window.LeadAssistantWidget = {
        init: function (options) {
            if (!options || !options.apiUrl) {
                throw new Error('LeadAssistantWidget.init requires { apiUrl }');
            }
            return new LeadAssistantWidget(options);
        }
    };
})(window, document);
