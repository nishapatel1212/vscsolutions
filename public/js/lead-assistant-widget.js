/**
 * lead-assistant-widget.js
 * -------------------------------------------------------------
 * Embeddable widget for the external marketing site, in two modes:
 *
 *  - "live" (default, data-mode="live"): a real live chat, HTTP-polling
 *    based (no WebSockets — this backend runs on shared hosting with no
 *    long-running process). Starts a conversation against
 *    POST /api/chat/start, polls GET /api/chat/{token}/messages, and sends
 *    via POST /api/chat/{token}/messages. See PublicChatController.
 *
 *  - "lead" (data-mode="lead"): the original rule-based (no LLM) scripted
 *    Q&A flow — name -> contact method -> contact value -> free-text job
 *    description -> POST /api/leads. Kept for clients who don't want live
 *    chat. See LeadController::store.
 *
 * Auto-initializes from the embedding <script> tag's own data attributes
 * (no second inline <script> needed):
 *
 *   <link rel="stylesheet" href="https://CRM-DOMAIN/css/lead-assistant-widget.css">
 *   <script src="https://CRM-DOMAIN/js/lead-assistant-widget.js"
 *           data-api="https://CRM-DOMAIN/api"
 *           data-mode="live"
 *           data-offset-bottom="96"
 *           defer></script>
 *
 * data-offset-bottom lets the launcher sit above another fixed bottom-right
 * element (e.g. a WhatsApp "Click to Chat" button) — default 96px.
 *
 * LeadAssistantWidget.init({...}) is still available for manual setup
 * (e.g. the old { apiUrl, source } shape for "lead" mode) when no
 * data-api attribute is present on the script tag.
 *
 * Vanilla JS, no jQuery dependency, no CDN — the embedding site may not
 * load either.
 */
(function (window, document) {
    'use strict';

    /* ============================================================
     * Shared helpers
     * ============================================================ */

    function escapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    function safeStorage() {
        // localStorage can throw (private browsing, blocked storage) —
        // never let that break the widget.
        try {
            var testKey = '__lea_test__';
            window.localStorage.setItem(testKey, '1');
            window.localStorage.removeItem(testKey);
            return window.localStorage;
        } catch (e) {
            return null;
        }
    }

    /**
     * Minimal focus trap + Esc-to-close for the panel, while it's open.
     */
    function trapFocus(panel, onEscape) {
        function handleKeydown(e) {
            if (e.key === 'Escape') {
                onEscape();
                return;
            }

            if (e.key !== 'Tab') return;

            var focusable = panel.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
            if (!focusable.length) return;

            var first = focusable[0];
            var last = focusable[focusable.length - 1];

            if (e.shiftKey && document.activeElement === first) {
                e.preventDefault();
                last.focus();
            } else if (!e.shiftKey && document.activeElement === last) {
                e.preventDefault();
                first.focus();
            }
        }

        panel.addEventListener('keydown', handleKeydown);
        return function () {
            panel.removeEventListener('keydown', handleKeydown);
        };
    }

    /* ============================================================
     * Shared chrome: launcher + panel + header, used by both modes
     * ============================================================ */

    function buildChrome(options) {
        var root = document.createElement('div');
        root.className = 'lea-widget';
        if (options.offsetBottom) {
            root.style.setProperty('--lea-offset-bottom', options.offsetBottom + 'px');
        }

        root.innerHTML =
            '<button type="button" class="lea-launcher" aria-label="Open chat" aria-expanded="false">' +
                '<span class="lea-launcher-icon" aria-hidden="true">\uD83D\uDCAC</span>' +
            '</button>' +
            '<div class="lea-panel" role="dialog" aria-modal="true" aria-label="Chat">' +
                '<div class="lea-header">' +
                    '<div class="lea-header-identity">' +
                        '<img class="lea-header-logo" alt="" hidden>' +
                        '<div>' +
                            '<strong class="lea-header-name">Chat</strong>' +
                            '<div class="lea-header-status"><span class="lea-status-dot"></span><span class="lea-status-text"></span></div>' +
                        '</div>' +
                    '</div>' +
                    '<button type="button" class="lea-close" aria-label="Close chat">&times;</button>' +
                '</div>' +
                '<div class="lea-body"></div>' +
            '</div>';

        document.body.appendChild(root);

        var launcher = root.querySelector('.lea-launcher');
        var closeBtn = root.querySelector('.lea-close');
        var untrap = null;

        function open() {
            root.classList.add('lea-open');
            launcher.setAttribute('aria-expanded', 'true');
            untrap = trapFocus(root.querySelector('.lea-panel'), close);
            var firstFocusable = root.querySelector('.lea-body input, .lea-body textarea, .lea-body button');
            if (firstFocusable) firstFocusable.focus();
            if (options.onOpen) options.onOpen();
        }

        function close() {
            root.classList.remove('lea-open');
            launcher.setAttribute('aria-expanded', 'false');
            if (untrap) untrap();
            launcher.focus();
            if (options.onClose) options.onClose();
        }

        launcher.addEventListener('click', function () {
            if (root.classList.contains('lea-open')) close();
            else open();
        });
        closeBtn.addEventListener('click', close);

        return {
            root: root,
            body: root.querySelector('.lea-body'),
            open: open,
            close: close,
            isOpen: function () { return root.classList.contains('lea-open'); },
            setBranding: function (branding) {
                var logo = root.querySelector('.lea-header-logo');
                var name = root.querySelector('.lea-header-name');
                var dot = root.querySelector('.lea-status-dot');
                var statusText = root.querySelector('.lea-status-text');

                if (branding.logo) {
                    logo.src = branding.logo;
                    logo.hidden = false;
                }
                if (branding.company_name) {
                    name.textContent = branding.company_name;
                }
                dot.className = 'lea-status-dot ' + (branding.online ? 'lea-status-online' : 'lea-status-offline');
                statusText.textContent = branding.online ? 'Online' : 'Offline';
            },
        };
    }

    /* ============================================================
     * Mode: "lead" — the original scripted Q&A flow
     * ============================================================ */

    function LeadQaWidget(options) {
        this.apiUrl = options.apiUrl;
        this.source = options.source || 'lead_assistant_widget';
        this.answers = { name: '', contact_method: '', phone: '', email: '', message: '' };
        this.stepIndex = 0;
        this.steps = ['name', 'contact_method', 'contact_value', 'message', 'submitting', 'done'];

        this.chrome = buildChrome({
            offsetBottom: options.offsetBottom,
            onOpen: this._onOpen.bind(this),
        });
        this.chrome.setBranding({ company_name: 'Get a quote', online: true });
        this.chrome.root.querySelector('.lea-status-dot').style.display = 'none';
    }

    LeadQaWidget.prototype._onOpen = function () {
        if (this.stepIndex === 0 && !this.chrome.body.innerHTML) {
            this._render();
        }
    };

    LeadQaWidget.prototype._render = function () {
        var step = this.steps[this.stepIndex];
        this.chrome.body.innerHTML = '';

        if (step === 'name') {
            this._renderTextStep("What's your name?", 'name', 'text', 'Your name');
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

    LeadQaWidget.prototype._renderTextStep = function (question, field, type, placeholder) {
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

        this.chrome.body.appendChild(q);
        this.chrome.body.appendChild(input);
        this.chrome.body.appendChild(error);
        this.chrome.body.appendChild(actions);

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

    LeadQaWidget.prototype._renderContactMethodStep = function () {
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

        this.chrome.body.appendChild(q);
        this.chrome.body.appendChild(row);
    };

    LeadQaWidget.prototype._renderContactValueStep = function () {
        var byPhone = this.answers.contact_method === 'phone';
        var field = byPhone ? 'phone' : 'email';
        var question = byPhone ? "What's your phone number?" : "What's your email address?";
        var type = byPhone ? 'tel' : 'email';
        var placeholder = byPhone ? '04xx xxx xxx' : 'you@example.com';

        this._renderTextStep(question, field, type, placeholder);
    };

    LeadQaWidget.prototype._renderMessageStep = function () {
        var self = this;
        var q = document.createElement('p');
        q.className = 'lea-question';
        q.textContent = 'What can we help with?';

        var textarea = document.createElement('textarea');
        textarea.className = 'lea-textarea';
        textarea.placeholder = 'Briefly describe the job...';
        textarea.value = this.answers.message || '';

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

        this.chrome.body.appendChild(q);
        this.chrome.body.appendChild(textarea);
        this.chrome.body.appendChild(honeypot);
        this.chrome.body.appendChild(error);
        this.chrome.body.appendChild(actions);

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

    LeadQaWidget.prototype._submit = function () {
        var self = this;
        this.chrome.body.innerHTML = '<p class="lea-question">Sending...</p>';

        var payload = {
            name: this.answers.name,
            phone: this.answers.phone || '',
            email: this.answers.email || '',
            message: this.answers.message,
            source: this.source,
            website: this.answers._honeypot || '',
        };

        fetch(this.apiUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(payload),
        })
            .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
            .then(function (result) {
                self.stepIndex++;
                if (result.ok && result.data.success) {
                    self.chrome.body.innerHTML = '<div class="lea-success"><p>' + escapeHtml(result.data.message) + '</p></div>';
                } else {
                    self._renderFailure();
                }
            })
            .catch(function () {
                self.stepIndex++;
                self._renderFailure();
            });
    };

    LeadQaWidget.prototype._renderFailure = function () {
        this.chrome.body.innerHTML = '<div class="lea-fail"><p>Something went wrong sending your message. Please try again shortly, or contact us directly.</p></div>';
    };

    /* ============================================================
     * Mode: "live" — real live chat over HTTP polling
     * ============================================================ */

    var POLL_OPEN_MS = 3000;
    var POLL_MINIMISED_MS = 15000;
    var STORAGE_KEY = 'lea_live_chat_v1';

    function LiveChatWidget(options) {
        this.apiBase = options.apiBase.replace(/\/$/, '');
        this.offsetBottom = options.offsetBottom;
        this.storage = safeStorage();
        this.state = this._loadState();
        this.pollTimer = null;
        this.lastMessageId = 0;
        this.config = null;

        this.chrome = buildChrome({
            offsetBottom: options.offsetBottom,
            onOpen: this._onOpen.bind(this),
            onClose: this._onClose.bind(this),
        });

        this._loadConfig();

        document.addEventListener('visibilitychange', this._onVisibilityChange.bind(this));
    }

    LiveChatWidget.prototype._loadState = function () {
        if (!this.storage) return {};
        try {
            return JSON.parse(this.storage.getItem(STORAGE_KEY) || '{}');
        } catch (e) {
            return {};
        }
    };

    LiveChatWidget.prototype._saveState = function () {
        if (!this.storage) return;
        try {
            this.storage.setItem(STORAGE_KEY, JSON.stringify(this.state));
        } catch (e) {
            // ignore
        }
    };

    LiveChatWidget.prototype._loadConfig = function () {
        var self = this;
        fetch(this.apiBase + '/chat/config', { headers: { Accept: 'application/json' } })
            .then(function (res) { return res.json(); })
            .then(function (config) {
                self.config = config;
                self.chrome.setBranding(config);
            })
            .catch(function () {
                self.config = { online: true, enabled: true, greeting: 'Hi! How can we help?' };
            });
    };

    LiveChatWidget.prototype._onOpen = function () {
        if (this.state.visitorToken) {
            this._renderChatView();
            this._startPolling(POLL_OPEN_MS);
        } else if (!this.chrome.body.innerHTML) {
            this._renderGreetingView();
        }
    };

    LiveChatWidget.prototype._onClose = function () {
        if (this.state.visitorToken) {
            this._startPolling(POLL_MINIMISED_MS);
        } else {
            this._stopPolling();
        }
    };

    LiveChatWidget.prototype._onVisibilityChange = function () {
        if (!this.state.visitorToken) return;

        if (document.hidden) {
            this._stopPolling();
        } else {
            this._startPolling(this.chrome.isOpen() ? POLL_OPEN_MS : POLL_MINIMISED_MS);
        }
    };

    /* ---- Greeting / quick replies / start-chat form ---- */

    LiveChatWidget.prototype._renderGreetingView = function () {
        var self = this;
        var body = this.chrome.body;
        body.innerHTML = '';

        var greeting = document.createElement('p');
        greeting.className = 'lea-question';
        greeting.textContent = (this.config && this.config.greeting) || 'Hi! How can we help?';
        body.appendChild(greeting);

        var online = !this.config || this.config.online !== false;

        if (online) {
            var chips = document.createElement('div');
            chips.className = 'lea-chip-row';

            var phone = (this.config && this.config.phone) || '';

            [
                { label: 'Get a quote', action: function () { self._renderStartForm('I\'d like a quote for a job.'); } },
                { label: 'Emergency \u2013 call now', action: function () { window.location.href = 'tel:' + phone.replace(/[^+\d]/g, ''); }, href: phone ? 'tel:' + phone.replace(/[^+\d]/g, '') : null },
                { label: 'EV charger', action: function () { self._renderStartForm('I\'m interested in an EV charger installation.'); } },
                { label: 'Talk to someone', action: function () { self._renderStartForm(''); } },
            ].forEach(function (chip) {
                var btn = document.createElement(chip.href ? 'a' : 'button');
                btn.className = 'lea-chip';
                btn.textContent = chip.label;
                if (chip.href) {
                    btn.href = chip.href;
                } else {
                    btn.type = 'button';
                    btn.addEventListener('click', chip.action);
                }
                chips.appendChild(btn);
            });

            body.appendChild(chips);
        } else {
            this._renderOfflineForm();
        }
    };

    LiveChatWidget.prototype._renderStartForm = function (prefilledMessage) {
        var self = this;
        var body = this.chrome.body;
        body.innerHTML = '';

        var q = document.createElement('p');
        q.className = 'lea-question';
        q.textContent = "First, a couple of details so we can get back to you:";
        body.appendChild(q);

        var nameInput = document.createElement('input');
        nameInput.type = 'text';
        nameInput.className = 'lea-input';
        nameInput.placeholder = 'Your name';

        var phoneInput = document.createElement('input');
        phoneInput.type = 'tel';
        phoneInput.className = 'lea-input';
        phoneInput.placeholder = 'Phone (or email below)';

        var emailInput = document.createElement('input');
        emailInput.type = 'email';
        emailInput.className = 'lea-input';
        emailInput.placeholder = 'Email (optional)';

        var messageInput = document.createElement('textarea');
        messageInput.className = 'lea-textarea';
        messageInput.placeholder = 'What can we help with?';
        messageInput.value = prefilledMessage || '';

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
        var startBtn = document.createElement('button');
        startBtn.type = 'button';
        startBtn.className = 'lea-btn-primary';
        startBtn.textContent = 'Start chat';
        actions.appendChild(startBtn);

        [nameInput, phoneInput, emailInput, messageInput, honeypot, error, actions].forEach(function (el) {
            body.appendChild(el);
        });

        nameInput.focus();

        startBtn.addEventListener('click', function () {
            var name = nameInput.value.trim();
            var phone = phoneInput.value.trim();
            var email = emailInput.value.trim();
            var message = messageInput.value.trim();

            if (!name) {
                error.textContent = 'Please tell us your name.';
                error.style.display = '';
                return;
            }
            if (!phone && !email) {
                error.textContent = 'Please provide a phone number or email.';
                error.style.display = '';
                return;
            }
            if (!message) {
                error.textContent = 'Please describe what you need.';
                error.style.display = '';
                return;
            }

            self._startChat({ name: name, phone: phone, email: email, message: message, website: honeypot.value });
        });
    };

    LiveChatWidget.prototype._startChat = function (data) {
        var self = this;
        this.chrome.body.innerHTML = '<p class="lea-question">Starting chat...</p>';

        fetch(this.apiBase + '/chat/start', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({
                name: data.name,
                phone: data.phone,
                email: data.email,
                message: data.message,
                website: data.website,
                source_url: window.location.href,
            }),
        })
            .then(function (res) { return res.json(); })
            .then(function (result) {
                if (!result.success || !result.visitor_token) {
                    self._renderStartFailure();
                    return;
                }

                self.state = { visitorToken: result.visitor_token, name: data.name };
                self._saveState();
                self.lastMessageId = 0;

                self._renderChatView();
                self._appendMessage({ sender_type: 'visitor', body: data.message, created_at: '' });
                self._startPolling(POLL_OPEN_MS);
            })
            .catch(function () {
                self._renderStartFailure();
            });
    };

    LiveChatWidget.prototype._renderStartFailure = function () {
        this.chrome.body.innerHTML = '<div class="lea-fail"><p>Something went wrong starting the chat. Please try again, or call us directly.</p></div>';
    };

    LiveChatWidget.prototype._renderOfflineForm = function () {
        var self = this;
        var body = this.chrome.body;
        body.innerHTML = '';

        var q = document.createElement('p');
        q.className = 'lea-question';
        q.textContent = (this.config && this.config.offline_message) || "We're offline right now \u2014 leave a message and we'll call you back.";
        body.appendChild(q);

        var nameInput = document.createElement('input');
        nameInput.type = 'text';
        nameInput.className = 'lea-input';
        nameInput.placeholder = 'Your name';

        var phoneInput = document.createElement('input');
        phoneInput.type = 'tel';
        phoneInput.className = 'lea-input';
        phoneInput.placeholder = 'Phone (or email below)';

        var emailInput = document.createElement('input');
        emailInput.type = 'email';
        emailInput.className = 'lea-input';
        emailInput.placeholder = 'Email (optional)';

        var messageInput = document.createElement('textarea');
        messageInput.className = 'lea-textarea';
        messageInput.placeholder = 'What can we help with?';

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
        var sendBtn = document.createElement('button');
        sendBtn.type = 'button';
        sendBtn.className = 'lea-btn-primary';
        sendBtn.textContent = 'Leave a message';
        actions.appendChild(sendBtn);

        [nameInput, phoneInput, emailInput, messageInput, honeypot, error, actions].forEach(function (el) {
            body.appendChild(el);
        });

        nameInput.focus();

        sendBtn.addEventListener('click', function () {
            var name = nameInput.value.trim();
            var phone = phoneInput.value.trim();
            var email = emailInput.value.trim();
            var message = messageInput.value.trim();

            if (!name || (!phone && !email) || !message) {
                error.textContent = 'Please fill in your name, a way to reach you, and a short message.';
                error.style.display = '';
                return;
            }

            // Offline -> an immediate Lead (not a chat conversation nobody
            // is watching) via the same public /api/leads endpoint the
            // plain contact form uses.
            body.innerHTML = '<p class="lea-question">Sending...</p>';

            fetch(self.apiBase + '/leads', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({
                    name: name,
                    phone: phone,
                    email: email,
                    message: message,
                    source: 'lead_assistant_widget_offline',
                    website: honeypot.value,
                }),
            })
                .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
                .then(function (result) {
                    if (result.ok && result.data.success) {
                        body.innerHTML = '<div class="lea-success"><p>' + escapeHtml(result.data.message) + '</p></div>';
                    } else {
                        body.innerHTML = '<div class="lea-fail"><p>Something went wrong sending your message. Please try again shortly.</p></div>';
                    }
                })
                .catch(function () {
                    body.innerHTML = '<div class="lea-fail"><p>Something went wrong sending your message. Please try again shortly.</p></div>';
                });
        });
    };

    /* ---- Live thread ---- */

    LiveChatWidget.prototype._renderChatView = function () {
        var self = this;
        var body = this.chrome.body;
        body.innerHTML =
            '<div class="lea-messages" aria-live="polite"></div>' +
            '<div class="lea-start-new"><button type="button" class="lea-link-btn">Start new chat</button></div>' +
            '<form class="lea-reply-form">' +
                '<textarea class="lea-textarea lea-reply-textarea" placeholder="Type a message..." aria-label="Message"></textarea>' +
                '<button type="submit" class="lea-btn-primary" aria-label="Send">&#10148;</button>' +
            '</form>';

        this.messagesEl = body.querySelector('.lea-messages');

        body.querySelector('.lea-link-btn').addEventListener('click', function () {
            if (!window.confirm('Start a new chat? This will end your current conversation.')) return;
            self._resetState();
            self._renderGreetingView();
        });

        var form = body.querySelector('.lea-reply-form');
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var textarea = form.querySelector('textarea');
            var value = textarea.value.trim();
            if (!value) return;
            textarea.value = '';
            self._appendMessage({ sender_type: 'visitor', body: value });
            self._sendMessage(value);
        });
    };

    LiveChatWidget.prototype._resetState = function () {
        this._stopPolling();
        this.state = {};
        this._saveState();
        this.lastMessageId = 0;
    };

    LiveChatWidget.prototype._appendMessage = function (message) {
        if (!this.messagesEl) return;

        var bubble = document.createElement('div');
        bubble.className = 'lea-bubble lea-bubble-' + message.sender_type;
        var text = escapeHtml(message.body).replace(/\n/g, '<br>');
        bubble.innerHTML = text + (message.from ? '<span class="lea-bubble-meta">' + escapeHtml(message.from) + '</span>' : '');
        this.messagesEl.appendChild(bubble);
        this.messagesEl.scrollTop = this.messagesEl.scrollHeight;
    };

    LiveChatWidget.prototype._sendMessage = function (body) {
        var self = this;
        if (!this.state.visitorToken) return;

        fetch(this.apiBase + '/chat/' + this.state.visitorToken + '/messages', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ body: body }),
        })
            .then(function (res) { return res.json(); })
            .then(function (result) {
                if (result.success && result.message) {
                    self.lastMessageId = Math.max(self.lastMessageId, result.message.id);
                }
            })
            .catch(function () {});
    };

    LiveChatWidget.prototype._startPolling = function (interval) {
        var self = this;
        this._stopPolling();
        this._poll();
        this.pollTimer = window.setInterval(function () { self._poll(); }, interval);
    };

    LiveChatWidget.prototype._stopPolling = function () {
        if (this.pollTimer) {
            window.clearInterval(this.pollTimer);
            this.pollTimer = null;
        }
    };

    LiveChatWidget.prototype._poll = function () {
        var self = this;
        if (!this.state.visitorToken) return;

        var url = this.apiBase + '/chat/' + this.state.visitorToken + '/messages' + (this.lastMessageId ? '?after=' + this.lastMessageId : '');

        fetch(url, { headers: { Accept: 'application/json' } })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (data) {
                if (!data || !data.success) return;

                data.messages.forEach(function (m) {
                    // Don't re-render the optimistic echo of our own just-sent message.
                    if (m.id <= self.lastMessageId) return;
                    self._appendMessage(m);
                    self.lastMessageId = m.id;
                });
            })
            .catch(function () {});
    };

    /* ============================================================
     * Public API: init() + auto-init from the <script> tag
     * ============================================================ */

    function init(options) {
        options = options || {};
        var mode = options.mode || 'lead';

        if (mode === 'live') {
            return new LiveChatWidget({
                apiBase: options.apiBase,
                offsetBottom: options.offsetBottom || 96,
            });
        }

        return new LeadQaWidget({
            apiUrl: options.apiUrl,
            source: options.source,
            offsetBottom: options.offsetBottom || 96,
        });
    }

    window.LeadAssistantWidget = { init: init };

    // Auto-init from the embedding <script> tag's own data attributes —
    // document.currentScript is only valid synchronously while this file
    // is first executing, so capture it now, not inside a callback.
    var currentScript = document.currentScript;

    function autoInit() {
        if (!currentScript) return;

        var apiBase = currentScript.getAttribute('data-api');
        if (!apiBase) return; // no data-api -> rely on a manual init() call, as before

        var mode = currentScript.getAttribute('data-mode') || 'live';
        var offsetBottom = parseInt(currentScript.getAttribute('data-offset-bottom'), 10) || 96;

        if (mode === 'live') {
            init({ mode: 'live', apiBase: apiBase, offsetBottom: offsetBottom });
        } else {
            init({ mode: 'lead', apiUrl: apiBase.replace(/\/$/, '') + '/leads', offsetBottom: offsetBottom });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', autoInit);
    } else {
        autoInit();
    }
})(window, document);
