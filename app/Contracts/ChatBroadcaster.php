<?php

namespace App\Contracts;

use App\Models\ChatMessage;

interface ChatBroadcaster
{
    /**
     * Notify anything listening that a new message was posted to a
     * conversation. The default PollingBroadcaster is a no-op — clients
     * find new messages via GET /api/chat/{token}/messages?after={id} and
     * the admin inbox's own short poll — but this is the seam a real-time
     * driver (Reverb/Pusher) plugs into later without touching callers.
     */
    public function broadcastMessage(ChatMessage $message): void;
}
