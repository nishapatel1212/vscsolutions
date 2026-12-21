<?php

namespace App\Services\Chat;

use App\Contracts\ChatBroadcaster;
use App\Jobs\SendQueuedEmailJob;
use App\Jobs\SendSmsJob;
use App\Mail\MarketingEmail;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\EmailSend;
use App\Models\EmailTemplate;
use App\Models\SmsSend;
use App\Models\SmsTemplate;
use Carbon\Carbon;

/**
 * Core live-chat logic shared by the public API (PublicChatController) and
 * the admin inbox (ChatInboxController) — starting a conversation, posting
 * a message, and working out whether the business is "online" right now.
 */
class ChatService
{
    public const TIMEZONE = 'Australia/Melbourne';
    public const QUIET_HOURS_START = 8;
    public const QUIET_HOURS_END = 20;

    private const WEEKDAY_KEYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    public function __construct(private readonly ChatBroadcaster $broadcaster)
    {
    }

    public function startConversation(array $data): ChatConversation
    {
        $conversation = ChatConversation::create([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'status' => 'open',
            'source_url' => $data['source_url'] ?? null,
            'ip_hash' => isset($data['ip']) ? hash('sha256', $data['ip']) : null,
            'last_visitor_seen_at' => now(),
        ]);

        if (!empty($data['message'])) {
            $this->postMessage($conversation, 'visitor', $data['message']);
        }

        return $conversation;
    }

    public function postMessage(ChatConversation $conversation, string $senderType, string $body, ?int $userId = null): ChatMessage
    {
        $message = $conversation->messages()->create([
            'sender_type' => $senderType,
            'user_id' => $userId,
            'body' => $body,
        ]);

        $touch = ['last_message_at' => now()];

        if ($senderType === 'visitor') {
            $touch['last_visitor_seen_at'] = now();
            // A new visitor message after staff already replied re-opens
            // the handover window — don't hand over a conversation staff
            // are actively (if slowly) engaged in.
        } elseif ($senderType === 'staff') {
            $touch['last_staff_reply_at'] = now();
            $touch['status'] = 'open';
        }

        $conversation->update($touch);

        $this->broadcaster->broadcastMessage($message);

        return $message;
    }

    /**
     * Whether the business is taking live chats right now: chat has to be
     * enabled, and — if chat_hours is configured — the current time has to
     * fall inside today's window. No chat_hours configured at all means
     * "always online" (a client who hasn't set hours yet shouldn't be
     * silently offline).
     */
    public function isOnline(?Carbon $now = null): bool
    {
        if (!company('chat_enabled', true)) {
            return false;
        }

        $hours = company('chat_hours');

        if (empty($hours)) {
            return true;
        }

        $now = ($now ?? now())->clone()->timezone(self::TIMEZONE);
        $key = self::WEEKDAY_KEYS[$now->dayOfWeekIso - 1];
        $today = $hours[$key] ?? null;

        if (empty($today) || empty($today['open']) || empty($today['close'])) {
            return false;
        }

        $open = Carbon::parse($now->toDateString() . ' ' . $today['open'], self::TIMEZONE);
        $close = Carbon::parse($now->toDateString() . ' ' . $today['close'], self::TIMEZONE);

        return $now->between($open, $close);
    }

    /**
     * A conversation with no new activity for chat_session_hours (default
     * 24) is treated by the widget as stale: it starts a fresh conversation
     * on next open instead of reloading this one. The conversation itself
     * is never deleted or closed by this — it just stops being "current"
     * for the returning visitor. See PublicChatController::messages().
     */
    public function isSessionExpired(ChatConversation $conversation, ?Carbon $now = null): bool
    {
        $last = $conversation->last_message_at ?? $conversation->created_at;

        if (!$last) {
            return false;
        }

        $hours = (int) company('chat_session_hours', 24);
        $now = $now ?? now();

        return $last->lt($now->clone()->subHours($hours));
    }

    public function isWithinQuietHours(?Carbon $now = null): bool
    {
        $now = ($now ?? now())->clone()->timezone(self::TIMEZONE);

        return $now->hour >= self::QUIET_HOURS_START && $now->hour < self::QUIET_HOURS_END;
    }

    /**
     * Alerts staff that a new live chat has come in, via the "New Live
     * Chat" SMS/Email templates (seeded by SmsTemplateSeeder /
     * EmailTemplateSeeder), sent to the business's own phone/email — same
     * queued-job + sends-log pattern as every other outbound message in
     * this app (see AutomationRuleEngine::sendSms()/sendEmail()). Respects
     * the same 8am-8pm quiet hours as automated customer messages; outside
     * that window the alert is simply skipped (staff will see the new
     * conversation in the inbox regardless).
     */
    public function alertStaffOfNewConversation(ChatConversation $conversation): void
    {
        if (!$this->isWithinQuietHours()) {
            return;
        }

        $channel = company('chat_alert_channel', 'email');
        $placeholders = [
            '{{name}}' => $conversation->name ?? 'A visitor',
            '{{phone}}' => $conversation->phone ?? '',
            '{{message}}' => $conversation->messages()->where('sender_type', 'visitor')->value('body') ?? '',
            '{{company_name}}' => company('company_name', ''),
        ];

        if (in_array($channel, ['sms', 'both'], true)) {
            $this->alertBySms($conversation, $placeholders);
        }

        if (in_array($channel, ['email', 'both'], true)) {
            $this->alertByEmail($conversation, $placeholders);
        }
    }

    private function alertBySms(ChatConversation $conversation, array $placeholders): void
    {
        $template = SmsTemplate::where('name', 'New Live Chat')->first();
        $toPhone = company('phone');

        if (!$template || empty($toPhone)) {
            return;
        }

        $message = str_replace(array_keys($placeholders), array_values($placeholders), $template->message);

        $smsSend = SmsSend::create([
            'sms_template_id' => $template->id,
            'customer_id' => null,
            'sent_by' => null,
            'phone' => $toPhone,
            'message' => $message,
            'status' => 'queued',
            'related_type' => ChatConversation::class,
            'related_id' => $conversation->id,
        ]);

        SendSmsJob::dispatch($toPhone, $message, $smsSend->id);
    }

    private function alertByEmail(ChatConversation $conversation, array $placeholders): void
    {
        $template = EmailTemplate::where('name', 'New Live Chat')->first();
        $toEmail = company('email');

        if (!$template || empty($toEmail)) {
            return;
        }

        $body = str_replace(array_keys($placeholders), array_values($placeholders), $template->body);

        $emailSend = EmailSend::create([
            'email_template_id' => $template->id,
            'customer_id' => null,
            'sent_by' => null,
            'email' => $toEmail,
            'status' => 'queued',
            'related_type' => ChatConversation::class,
            'related_id' => $conversation->id,
        ]);

        SendQueuedEmailJob::dispatch(new MarketingEmail($template->subject, $body), $toEmail, $emailSend->id);
    }

    public function publicConfig(): array
    {
        return [
            'company_name' => company('company_name', ''),
            'logo' => company('logo_path') ? asset(company('logo_path')) : null,
            'phone' => company('phone', ''),
            'greeting' => company('chat_greeting') ?: 'Hi! How can we help?',
            'offline_message' => company('chat_offline_message') ?: "We're offline right now — leave a message and we'll call you back.",
            'online' => $this->isOnline(),
            'enabled' => (bool) company('chat_enabled', true),
            'widget_version' => $this->widgetVersion(),
        ];
    }

    /**
     * Cache-busting version for the embeddable widget's JS/CSS, used by
     * public/js/lead-assistant-loader.js to inject
     * lead-assistant-widget.{js,css}?v={this} so a browser never serves a
     * stale copy of either file after a deploy. Defaults to the newer of
     * the two files' mtimes (nothing to remember on deploy); set
     * config('chat.widget_version') / CHAT_WIDGET_VERSION in .env to pin
     * an explicit value instead, e.g. if a CDN in front of this app
     * doesn't forward filesystem-accurate mtimes.
     */
    public function widgetVersion(): string
    {
        if ($pinned = config('chat.widget_version')) {
            return (string) $pinned;
        }

        $js = public_path('js/lead-assistant-widget.js');
        $css = public_path('css/lead-assistant-widget.css');

        $mtime = max(
            file_exists($js) ? filemtime($js) : 0,
            file_exists($css) ? filemtime($css) : 0,
        );

        return (string) ($mtime ?: time());
    }
}
