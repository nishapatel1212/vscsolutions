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
        root.className = 'lchat-widget';
        if (options.offsetBottom) {
            root.style.setProperty('--lchat-offset-bottom', options.offsetBottom + 'px');
        }

        root.innerHTML =
            '<div class="lchat-launcher-wrap">' +
                '<span class="lchat-launcher-label" aria-hidden="true">Chat with us</span>' +
                '<button type="button" class="lchat-launcher" aria-label="Open chat" aria-expanded="false">' +
                    '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 4h16v12H8l-4 4V4z" stroke="currentColor" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/></svg>' +
                '</button>' +
            '</div>' +
            '<div class="lchat-panel" role="dialog" aria-modal="true" aria-label="Chat">' +
                '<div class="lchat-header">' +
                    '<div class="lchat-header-identity">' +
                        '<img class="lchat-header-logo" alt="" hidden>' +
                        '<div>' +
                            '<strong class="lchat-header-name">Chat</strong>' +
                            '<div class="lchat-header-status"><span class="lchat-status-dot"></span><span class="lchat-status-text"></span></div>' +
                        '</div>' +
                    '</div>' +
                    '<button type="button" class="lchat-close" aria-label="Close chat">' +
                        '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>' +
                    '</button>' +
                '</div>' +
                '<div class="lchat-body"></div>' +
            '</div>';

        document.body.appendChild(root);

        var launcher = root.querySelector('.lchat-launcher');
        var closeBtn = root.querySelector('.lchat-close');
        var untrap = null;

        function open() {
            root.classList.add('lchat-open');
            launcher.setAttribute('aria-expanded', 'true');
            untrap = trapFocus(root.querySelector('.lchat-panel'), close);
            var firstFocusable = root.querySelector('.lchat-body input, .lchat-body textarea, .lchat-body button');
            if (firstFocusable) firstFocusable.focus();
            if (options.onOpen) options.onOpen();
        }

        function close() {
            root.classList.remove('lchat-open');
            launcher.setAttribute('aria-expanded', 'false');
            if (untrap) untrap();
            launcher.focus();
            if (options.onClose) options.onClose();
        }

        launcher.addEventListener('click', function () {
            if (root.classList.contains('lchat-open')) close();
            else open();
        });
        closeBtn.addEventListener('click', close);

        return {
            root: root,
            body: root.querySelector('.lchat-body'),
            open: open,
            close: close,
            isOpen: function () { return root.classList.contains('lchat-open'); },
            setBranding: function (branding) {
                var logo = root.querySelector('.lchat-header-logo');
                var name = root.querySelector('.lchat-header-name');
                var dot = root.querySelector('.lchat-status-dot');
                var statusText = root.querySelector('.lchat-status-text');

                if (branding.logo) {
                    logo.src = branding.logo;
                    logo.hidden = false;
                }
                if (branding.company_name) {
                    name.textContent = branding.company_name;
                }
                dot.className = 'lchat-status-dot ' + (branding.online ? 'lchat-status-online' : 'lchat-status-offline');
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
        this.chrome.root.querySelector('.lchat-status-dot').style.display = 'none';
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
        q.className = 'lchat-question';
        q.textContent = question;

        var input = document.createElement('input');
        input.type = type;
        input.className = 'lchat-input';
        input.placeholder = placeholder;
        input.value = this.answers[field] || '';

        var error = document.createElement('div');
        error.className = 'lchat-error';
        error.style.display = 'none';

        var actions = document.createElement('div');
        actions.className = 'lchat-actions';
        var next = document.createElement('button');
        next.type = 'button';
        next.className = 'lchat-btn-primary';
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
        q.className = 'lchat-question';
        q.textContent = 'Best way to reach you, ' + this.answers.name + '?';

        var row = document.createElement('div');
        row.className = 'lchat-choice-row';

        ['Phone', 'Email'].forEach(function (label) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'lchat-choice-btn';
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
        q.className = 'lchat-question';
        q.textContent = 'What can we help with?';

        var textarea = document.createElement('textarea');
        textarea.className = 'lchat-textarea';
        textarea.placeholder = 'Briefly describe the job...';
        textarea.value = this.answers.message || '';

        var honeypot = document.createElement('input');
        honeypot.type = 'text';
        honeypot.name = 'website';
        honeypot.className = 'lchat-hp';
        honeypot.tabIndex = -1;
        honeypot.autocomplete = 'off';

        var error = document.createElement('div');
        error.className = 'lchat-error';
        error.style.display = 'none';

        var actions = document.createElement('div');
        actions.className = 'lchat-actions';
        var submitBtn = document.createElement('button');
        submitBtn.type = 'button';
        submitBtn.className = 'lchat-btn-primary';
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
        this.chrome.body.innerHTML = '<p class="lchat-question">Sending...</p>';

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
                    self.chrome.body.innerHTML = '<div class="lchat-success"><p>' + escapeHtml(result.data.message) + '</p></div>';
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
        this.chrome.body.innerHTML = '<div class="lchat-fail"><p>Something went wrong sending your message. Please try again shortly, or contact us directly.</p></div>';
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
            this._resumeOrStartFresh();
        } else if (!this.chrome.body.innerHTML) {
            this._renderGreetingView();
        }
    };

    /**
     * Called when reopening the widget with a stored visitor_token. Checks
     * the conversation's current state before reloading it, rather than
     * assuming it's still the same chat the visitor left:
     *  - staff closed it -> "this chat has ended" + Start new chat, token cleared.
     *  - no activity for chat_session_hours (server-computed `expired`) ->
     *    silently start fresh, as if this were a brand new visitor.
     *  - token no longer found (e.g. deleted) -> same as expired.
     *  - otherwise -> resume exactly as before.
     * A network error here resumes the old thread optimistically rather
     * than losing it — polling will pick up anything missed.
     */
    LiveChatWidget.prototype._resumeOrStartFresh = function () {
        var self = this;
        var token = this.state.visitorToken;

        this.chrome.body.innerHTML = '<p class="lchat-question">Loading...</p>';

        fetch(this.apiBase + '/chat/' + token + '/messages', { headers: { Accept: 'application/json' } })
            .then(function (res) {
                if (res.status === 404) return { success: false, notFound: true };
                return res.ok ? res.json() : { success: false };
            })
            .then(function (data) {
                if (!data || !data.success) {
                    self._resetState();
                    self._renderGreetingView();
                    return;
                }

                if (data.status === 'closed') {
                    self._resetState();
                    self._renderEndedView();
                    return;
                }

                if (data.expired) {
                    self._resetState();
                    self._renderGreetingView();
                    return;
                }

                self._renderChatView();
                (data.messages || []).forEach(function (m) {
                    self._appendMessage(m);
                    self.lastMessageId = Math.max(self.lastMessageId, m.id);
                });
                self._startPolling(POLL_OPEN_MS);
            })
            .catch(function () {
                self._renderChatView();
                self._startPolling(POLL_OPEN_MS);
            });
    };

    /**
     * Shown when polling (or the resume check above) discovers staff have
     * closed the conversation. The visitor_token is already cleared by the
     * caller before this renders — "Start new chat" just shows a fresh
     * greeting, same as any new visitor.
     */
    LiveChatWidget.prototype._renderEndedView = function () {
        var self = this;
        var body = this.chrome.body;
        body.innerHTML =
            '<div class="lchat-success"><p>This chat has ended.</p></div>' +
            '<div class="lchat-start-new"><button type="button" class="lchat-btn-primary">Start new chat</button></div>';

        body.querySelector('.lchat-btn-primary').addEventListener('click', function () {
            self._renderGreetingView();
        });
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
        greeting.className = 'lchat-question';
        greeting.textContent = (this.config && this.config.greeting) || 'Hi! How can we help?';
        body.appendChild(greeting);

        var online = !this.config || this.config.online !== false;

        if (online) {
            var chips = document.createElement('div');
            chips.className = 'lchat-chip-row';

            var phone = (this.config && this.config.phone) || '';
            var phoneIcon = '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6.6 10.8c1.4 2.8 3.8 5.2 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.4c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.4 0 .8-.2 1L6.6 10.8z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round"/></svg>';

            [
                { label: 'Get a quote', action: function () { self._renderStartForm('I\'d like a quote for a job.'); } },
                {
                    label: 'Emergency \u2013 call now',
                    urgent: true,
                    icon: phoneIcon,
                    action: function () { window.location.href = 'tel:' + phone.replace(/[^+\d]/g, ''); },
                    href: phone ? 'tel:' + phone.replace(/[^+\d]/g, '') : null,
                },
                { label: 'EV charger', action: function () { self._renderStartForm('I\'m interested in an EV charger installation.'); } },
                { label: 'Talk to someone', action: function () { self._renderStartForm(''); } },
            ].forEach(function (chip) {
                var btn = document.createElement(chip.href ? 'a' : 'button');
                btn.className = 'lchat-chip' + (chip.urgent ? ' lchat-chip-urgent' : '');
                btn.innerHTML = (chip.icon || '') + '<span>' + escapeHtml(chip.label) + '</span>';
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
        q.className = 'lchat-question';
        q.textContent = "First, a couple of details so we can get back to you:";
        body.appendChild(q);

        var nameInput = document.createElement('input');
        nameInput.type = 'text';
        nameInput.className = 'lchat-input';
        nameInput.placeholder = 'Your name';

        var phoneInput = document.createElement('input');
        phoneInput.type = 'tel';
        phoneInput.className = 'lchat-input';
        phoneInput.placeholder = 'Phone (or email below)';

        var emailInput = document.createElement('input');
        emailInput.type = 'email';
        emailInput.className = 'lchat-input';
        emailInput.placeholder = 'Email (optional)';

        var messageInput = document.createElement('textarea');
        messageInput.className = 'lchat-textarea';
        messageInput.placeholder = 'What can we help with?';
        messageInput.value = prefilledMessage || '';

        var honeypot = document.createElement('input');
        honeypot.type = 'text';
        honeypot.name = 'website';
        honeypot.className = 'lchat-hp';
        honeypot.tabIndex = -1;
        honeypot.autocomplete = 'off';

        var error = document.createElement('div');
        error.className = 'lchat-error';
        error.style.display = 'none';

        var actions = document.createElement('div');
        actions.className = 'lchat-actions';
        var startBtn = document.createElement('button');
        startBtn.type = 'button';
        startBtn.className = 'lchat-btn-primary';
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
        this.chrome.body.innerHTML = '<p class="lchat-question">Starting chat...</p>';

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
        this.chrome.body.innerHTML = '<div class="lchat-fail"><p>Something went wrong starting the chat. Please try again, or call us directly.</p></div>';
    };

    LiveChatWidget.prototype._renderOfflineForm = function () {
        var self = this;
        var body = this.chrome.body;
        body.innerHTML = '';

        var q = document.createElement('p');
        q.className = 'lchat-question';
        q.textContent = (this.config && this.config.offline_message) || "We're offline right now \u2014 leave a message and we'll call you back.";
        body.appendChild(q);

        var nameInput = document.createElement('input');
        nameInput.type = 'text';
        nameInput.className = 'lchat-input';
        nameInput.placeholder = 'Your name';

        var phoneInput = document.createElement('input');
        phoneInput.type = 'tel';
        phoneInput.className = 'lchat-input';
        phoneInput.placeholder = 'Phone (or email below)';

        var emailInput = document.createElement('input');
        emailInput.type = 'email';
        emailInput.className = 'lchat-input';
        emailInput.placeholder = 'Email (optional)';

        var messageInput = document.createElement('textarea');
        messageInput.className = 'lchat-textarea';
        messageInput.placeholder = 'What can we help with?';

        var honeypot = document.createElement('input');
        honeypot.type = 'text';
        honeypot.name = 'website';
        honeypot.className = 'lchat-hp';
        honeypot.tabIndex = -1;
        honeypot.autocomplete = 'off';

        var error = document.createElement('div');
        error.className = 'lchat-error';
        error.style.display = 'none';

        var actions = document.createElement('div');
        actions.className = 'lchat-actions';
        var sendBtn = document.createElement('button');
        sendBtn.type = 'button';
        sendBtn.className = 'lchat-btn-primary';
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
            body.innerHTML = '<p class="lchat-question">Sending...</p>';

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
                        body.innerHTML = '<div class="lchat-success"><p>' + escapeHtml(result.data.message) + '</p></div>';
                    } else {
                        body.innerHTML = '<div class="lchat-fail"><p>Something went wrong sending your message. Please try again shortly.</p></div>';
                    }
                })
                .catch(function () {
                    body.innerHTML = '<div class="lchat-fail"><p>Something went wrong sending your message. Please try again shortly.</p></div>';
                });
        });
    };

    /* ---- Live thread ---- */

    LiveChatWidget.prototype._renderChatView = function () {
        var self = this;
        var body = this.chrome.body;
        body.innerHTML =
            '<div class="lchat-messages" aria-live="polite"></div>' +
            '<div class="lchat-start-new"><button type="button" class="lchat-link-btn">Start new chat</button></div>' +
            '<form class="lchat-reply-form">' +
                '<textarea class="lchat-textarea lchat-reply-textarea" placeholder="Type a message..." aria-label="Message"></textarea>' +
                '<button type="submit" class="lchat-btn-primary" aria-label="Send">&#10148;</button>' +
            '</form>';

        this.messagesEl = body.querySelector('.lchat-messages');

        body.querySelector('.lchat-link-btn').addEventListener('click', function () {
            if (!window.confirm('Start a new chat? This will end your current conversation.')) return;
            self._resetState();
            self._renderGreetingView();
        });

        var form = body.querySelector('.lchat-reply-form');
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
        bubble.className = 'lchat-bubble lchat-bubble-' + message.sender_type;
        var text = escapeHtml(message.body).replace(/\n/g, '<br>');
        bubble.innerHTML = text + (message.from ? '<span class="lchat-bubble-meta">' + escapeHtml(message.from) + '</span>' : '');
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
            .then(function (res) {
                if (res.status === 404) return { success: false, notFound: true };
                return res.ok ? res.json() : null;
            })
            .then(function (data) {
                if (!data) return;

                // Token no longer resolves (e.g. the conversation was
                // removed) — same graceful handling as "closed", minus the
                // ended-chat message since there's nothing to say goodbye to.
                if (data.notFound || !data.success) {
                    self._resetState();
                    self._renderGreetingView();
                    return;
                }

                // Staff closed the conversation while this tab was still
                // open on it — stop polling and show the ended state
                // instead of silently going quiet.
                if (data.status === 'closed') {
                    self._resetState();
                    self._renderEndedView();
                    return;
                }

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
