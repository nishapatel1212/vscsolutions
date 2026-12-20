<?php

namespace App\Services\Chat;

use App\Contracts\ChatBroadcaster;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Carbon\Carbon;

/**
 * Core live-chat logic shared by the public API (PublicChatController) and
 * the admin inbox (ChatInboxController) — starting a conversation, posting
 * a message, and working out whether the business is "online" right now.
 */
class ChatService
{
    public const TIMEZONE = 'Australia/Melbourne';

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
        ];
    }
}
