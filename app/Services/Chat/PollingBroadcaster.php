<?php

namespace App\Services\Chat;

use App\Contracts\ChatBroadcaster;
use App\Models\ChatMessage;

/**
 * Default ChatBroadcaster — does nothing, because transport is plain HTTP
 * polling (both the public widget and the admin inbox poll on a timer).
 * Chosen because this app runs on Hostinger shared hosting, which can't
 * host a long-running WebSocket/Reverb process. Swap CHAT_BROADCASTER to a
 * future 'reverb' driver once that's available without changing any
 * callers — see app/Providers/AppServiceProvider.php.
 */
class PollingBroadcaster implements ChatBroadcaster
{
    public function broadcastMessage(ChatMessage $message): void
    {
        // Intentionally empty.
    }
}
