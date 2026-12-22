<?php

namespace App\Services\Chat;

use App\Models\ChatConversation;
use App\Models\Lead;
use App\Services\JobClassifier;
use App\Services\Notifications\WorkflowEngine;
use Illuminate\Support\Facades\Log;

/**
 * Hands an unanswered live chat off to a Lead: if staff haven't replied
 * within company('chat_handover_minutes') of the conversation starting, or
 * the business is outside chat hours, post a system message and create a
 * Lead from the transcript — exactly the same entry point
 * (WorkflowEngine::startAllFor('lead_created', ...)) a normal contact-form
 * lead uses. Idempotent: a conversation can only ever produce one Lead
 * (guarded by lead_id being null).
 */
class ChatHandoverEngine
{
    public function __construct(
        private readonly ChatService $chat,
        private readonly JobClassifier $classifier,
        private readonly WorkflowEngine $workflows,
    ) {
    }

    /**
     * @return array<int, array{conversation: ChatConversation, result: string}>
     */
    public function processDue(): array
    {
        // Only conversations with no staff reply at all are candidates —
        // once a human has replied, the conversation is being handled and
        // should never be auto-converted into a Lead behind their back.
        $candidates = ChatConversation::whereNull('lead_id')
            ->whereNull('handover_at')
            ->whereNull('last_staff_reply_at')
            ->where('status', '!=', 'closed')
            ->get();

        $results = [];

        foreach ($candidates as $conversation) {
            if ($this->withinHandoverWindow($conversation)) {
                continue;
            }

            $results[] = [
                'conversation' => $conversation,
                'result' => $this->handover($conversation),
            ];
        }

        return $results;
    }

    /**
     * Staff have until chat_handover_minutes after the conversation started
     * to reply, UNLESS the business is outside chat hours — then it hands
     * over immediately regardless of the timer, since no one is expected
     * to be watching the inbox right now.
     */
    private function withinHandoverWindow(ChatConversation $conversation): bool
    {
        if (!$this->chat->isOnline()) {
            return false;
        }

        $minutes = (int) company('chat_handover_minutes', 3);

        return $conversation->created_at->diffInMinutes(now()) < $minutes;
    }

    private function handover(ChatConversation $conversation): string
    {
        $phone = $conversation->phone ? " on {$conversation->phone}" : '';
        $this->chat->postMessage(
            $conversation,
            'system',
            "Thanks — we'll call you back shortly{$phone}."
        );
        $conversation->update(['status' => 'waiting']);

        $lead = $this->convertToLead($conversation);

        Log::info('Chat handed over to lead', [
            'conversation_id' => $conversation->id,
            'lead_id' => $lead->id,
        ]);

        return "handed over to Lead #{$lead->id}";
    }

    /**
     * Creates a Lead from a conversation's visitor transcript and links it
     * back — shared by the automatic handover above and
     * ChatInboxController::convertToLead() (staff's manual "Convert to
     * lead" button), so both go through the exact same classification +
     * workflow entry point.
     */
    public function convertToLead(ChatConversation $conversation): Lead
    {
        $transcript = $conversation->messages()
            ->where('sender_type', 'visitor')
            ->orderBy('id')
            ->pluck('body')
            ->implode("\n");

        $lead = Lead::create([
            'name' => $conversation->name ?: 'Website visitor',
            'email' => $conversation->email,
            'phone' => $conversation->phone,
            'message' => $transcript ?: '(no message)',
            'source' => 'website_live_chat',
            // Same last-line-of-defense as LeadIntakeService::classifyOrNull()
            // — classification failing must never cost the lead/handover.
            'job_type' => $this->classifyOrNull($transcript ?: ''),
        ]);

        $conversation->update([
            'lead_id' => $lead->id,
            'handover_at' => now(),
        ]);

        $this->workflows->startAllFor('lead_created', $lead);

        return $lead;
    }

    private function classifyOrNull(string $transcript): ?string
    {
        try {
            return $this->classifier->classify($transcript);
        } catch (\Throwable $e) {
            Log::warning('Chat handover job classification failed; saving lead unclassified', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
