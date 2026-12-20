document.addEventListener('DOMContentLoaded', function () {
    const app = document.getElementById('liveChatApp');
    if (!app) return;

    const selectedId = app.dataset.selectedId;
    const messagesEl = document.getElementById('liveChatMessages');
    const replyForm = document.getElementById('liveChatReplyForm');

    if (!selectedId || !messagesEl) return;

    const messagesUrl = app.dataset.messagesUrlTemplate.replace('__ID__', selectedId);
    const replyUrl = app.dataset.replyUrlTemplate.replace('__ID__', selectedId);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    let lastId = 0;

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function renderMessage(message) {
        const wrap = document.createElement('div');
        wrap.className = 'live-chat-bubble live-chat-bubble-' + message.sender_type;
        wrap.innerHTML = escapeHtml(message.body).replace(/\n/g, '<br>')
            + '<span class="live-chat-bubble-meta">' + (message.from ? escapeHtml(message.from) + ' · ' : '') + escapeHtml(message.created_at) + '</span>';
        messagesEl.appendChild(wrap);
    }

    function poll() {
        fetch(messagesUrl + (lastId ? '?after=' + lastId : ''), { headers: { Accept: 'application/json' } })
            .then((res) => (res.ok ? res.json() : null))
            .then((data) => {
                if (!data) return;
                data.messages.forEach((m) => {
                    renderMessage(m);
                    lastId = m.id;
                });
                if (data.messages.length) {
                    messagesEl.scrollTop = messagesEl.scrollHeight;
                }
            })
            .catch(() => {});
    }

    poll();
    const interval = setInterval(poll, 3000);

    document.addEventListener('visibilitychange', function () {
        // Don't bother polling a hidden tab — saves requests on shared hosting.
        if (document.hidden) {
            clearInterval(interval);
        }
    });

    if (replyForm) {
        replyForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const textarea = replyForm.querySelector('textarea[name="body"]');
            const body = textarea.value.trim();
            if (!body) return;

            const button = replyForm.querySelector('button[type="submit"]');
            button.disabled = true;

            fetch(replyUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ body: body }),
            })
                .then(() => {
                    textarea.value = '';
                    poll();
                })
                .finally(() => {
                    button.disabled = false;
                });
        });
    }
});
