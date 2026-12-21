<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Services\Chat\ChatService;
use Illuminate\Http\Request;

/**
 * Public, unauthenticated endpoints for the embeddable live-chat widget
 * (public/js/lead-assistant-widget.js). Token-scoped — a visitor can only
 * ever see their own conversation, never anyone else's, via visitor_token.
 */
class PublicChatController extends Controller
{
    public function __construct(private readonly ChatService $chat)
    {
    }

    public function config()
    {
        return response()->json($this->chat->publicConfig());
    }

    public function start(Request $request)
    {
        // Honeypot: a hidden field real visitors never fill in — same
        // pattern as LeadController::store. Pretend to succeed so bots
        // don't learn to avoid it.
        if ($request->filled('website')) {
            return response()->json([
                'success' => true,
                'visitor_token' => null,
                'conversation_id' => null,
                'greeting' => '',
                'online' => false,
            ], 201);
        }

        $validated = validator($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'message' => 'required|string|max:2000',
            'source_url' => 'nullable|string|max:500',
        ]);

        if ($validated->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validated->errors(),
            ], 422);
        }

        if (!$this->chat->publicConfig()['enabled']) {
            return response()->json([
                'success' => false,
                'message' => 'Live chat is currently unavailable.',
            ], 503);
        }

        $conversation = $this->chat->startConversation([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'message' => $request->message,
            'source_url' => $request->source_url,
            'ip' => $request->ip(),
        ]);

        $this->chat->alertStaffOfNewConversation($conversation);

        $config = $this->chat->publicConfig();

        return response()->json([
            'success' => true,
            'visitor_token' => $conversation->visitor_token,
            'conversation_id' => $conversation->id,
            'greeting' => $config['greeting'],
            'online' => $config['online'],
        ], 201);
    }

    public function sendMessage(Request $request, string $token)
    {
        $conversation = ChatConversation::where('visitor_token', $token)->first();

        if (!$conversation || $conversation->status === 'closed') {
            return response()->json(['success' => false, 'message' => 'Conversation not found.'], 404);
        }

        $validated = validator($request->all(), [
            'body' => 'required|string|max:2000',
        ]);

        if ($validated->fails()) {
            return response()->json(['success' => false, 'errors' => $validated->errors()], 422);
        }

        $message = $this->chat->postMessage($conversation, 'visitor', $request->body);

        return response()->json([
            'success' => true,
            'message' => $this->serializeMessage($message),
        ], 201);
    }

    public function messages(Request $request, string $token)
    {
        $conversation = ChatConversation::where('visitor_token', $token)->first();

        if (!$conversation) {
            return response()->json(['success' => false, 'message' => 'Conversation not found.'], 404);
        }

        $conversation->update(['last_visitor_seen_at' => now()]);

        $messages = $conversation->messages()
            ->with('user:id,name')
            ->when($request->filled('after'), fn ($q) => $q->where('id', '>', (int) $request->query('after')))
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'status' => $conversation->status,
            'expired' => $this->chat->isSessionExpired($conversation),
            'last_message_at' => optional($conversation->last_message_at)->toIso8601String(),
            'messages' => $messages->map(fn ($m) => $this->serializeMessage($m)),
        ]);
    }

    /**
     * Never exposes a full staff name to the visitor — just a first name
     * (e.g. "Sam"), the same way a lot of chat widgets do.
     */
    private function serializeMessage(ChatMessage $message): array
    {
        return [
            'id' => $message->id,
            'sender_type' => $message->sender_type,
            'from' => $message->sender_type === 'staff' && $message->user
                ? explode(' ', trim($message->user->name))[0]
                : null,
            'body' => $message->body,
            'created_at' => $message->created_at->toIso8601String(),
        ];
    }
}
