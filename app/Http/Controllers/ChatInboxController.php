<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\Customer;
use App\Services\Chat\ChatHandoverEngine;
use App\Services\Chat\ChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatInboxController extends Controller
{
    public function __construct(
        private readonly ChatService $chat,
        private readonly ChatHandoverEngine $handoverEngine,
    ) {
    }

    public function index(Request $request)
    {
        $statusFilter = $request->query('status', 'open');

        $conversations = ChatConversation::with(['assignedUser', 'lead', 'customer'])
            ->withCount(['messages as unread_count' => fn ($q) => $q->where('sender_type', 'visitor')->whereNull('read_at')])
            ->when($statusFilter !== 'all', fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('last_message_at')
            ->get();

        $selected = null;

        if ($request->filled('id')) {
            $selected = ChatConversation::with(['assignedUser', 'lead', 'customer'])->find($request->integer('id'));
        }

        $customers = Customer::orderBy('name')->get(['id', 'name']);

        return view('admin_panel.live_chat.index', compact('conversations', 'selected', 'statusFilter', 'customers'));
    }

    public function messages(ChatConversation $conversation, Request $request)
    {
        $conversation->messages()
            ->where('sender_type', 'visitor')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = $conversation->messages()
            ->with('user:id,name')
            ->when($request->filled('after'), fn ($q) => $q->where('id', '>', (int) $request->query('after')))
            ->orderBy('id')
            ->get();

        return response()->json([
            'conversation' => [
                'id' => $conversation->id,
                'status' => $conversation->status,
                'name' => $conversation->name,
                'phone' => $conversation->phone,
                'email' => $conversation->email,
                'lead_id' => $conversation->lead_id,
                'customer_id' => $conversation->customer_id,
                'assigned_user_id' => $conversation->assigned_user_id,
            ],
            'messages' => $messages->map(fn ($m) => [
                'id' => $m->id,
                'sender_type' => $m->sender_type,
                'from' => $m->user?->name,
                'body' => $m->body,
                'created_at' => $m->created_at->format('g:ia'),
            ]),
        ]);
    }

    public function reply(ChatConversation $conversation, Request $request)
    {
        $request->validate(['body' => 'required|string|max:2000']);

        $message = $this->chat->postMessage($conversation, 'staff', $request->body, Auth::id());

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message_id' => $message->id]);
        }

        return back()->with('success', 'Reply sent.');
    }

    public function assign(ChatConversation $conversation)
    {
        $conversation->update(['assigned_user_id' => Auth::id()]);

        return back()->with('success', 'Assigned to you.');
    }

    public function close(ChatConversation $conversation)
    {
        $conversation->update(['status' => 'closed']);

        return back()->with('success', 'Conversation closed.');
    }

    public function reopen(ChatConversation $conversation)
    {
        $conversation->update(['status' => 'open']);

        return back()->with('success', 'Conversation reopened.');
    }

    /**
     * Manual "Convert to lead" — the automated path is
     * ChatHandoverEngine/chat:handover-due; this lets staff do it
     * immediately instead of waiting for the handover window.
     */
    public function convertToLead(ChatConversation $conversation)
    {
        if ($conversation->lead_id) {
            return back()->with('error', 'This conversation already has a linked lead.');
        }

        $lead = $this->handoverEngine->convertToLead($conversation);

        return redirect()->route('leads.show', $lead->id)->with('success', 'Converted to lead.');
    }

    public function linkCustomer(ChatConversation $conversation, Request $request)
    {
        $request->validate(['customer_id' => 'required|exists:customers,id']);

        $conversation->update(['customer_id' => $request->customer_id]);

        return back()->with('success', 'Linked to customer.');
    }

    public function unreadCount()
    {
        $count = ChatConversation::where('status', '!=', 'closed')
            ->whereHas('messages', fn ($q) => $q->where('sender_type', 'visitor')->whereNull('read_at'))
            ->count();

        return response()->json(['count' => $count]);
    }
}
