<?php

namespace App\Services;

use App\Models\Lead;
use App\Services\Notifications\WorkflowEngine;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Shared "a new inquiry came in" logic for every entry point that creates a
 * Lead from outside the app — the public contact-form endpoint
 * (LeadController::store, POST /api/leads) and the server-to-server
 * webhook (LeadWebhookController, POST /api/leads/webhook). Both validate
 * their own request shape first, then hand a plain array here so neither
 * duplicates classification, workflow kickoff, or dedupe.
 *
 * ChatHandoverEngine::convertToLead() deliberately does NOT go through
 * this service — a chat handover already has its own conversation record
 * as the source of truth and isn't an external submission that needs
 * idempotency/dedupe against repeats.
 */
class LeadIntakeService
{
    public const DEDUPE_WINDOW_MINUTES = 10;

    public function __construct(private readonly JobClassifier $classifier)
    {
    }

    /**
     * @param array{name: string, email?: ?string, phone?: ?string, message: string, source?: ?string, source_url?: ?string, external_id?: ?string} $data
     * @return array{lead: Lead, duplicate: bool}
     */
    public function ingest(array $data): array
    {
        $externalId = $data['external_id'] ?? null;

        if ($externalId && $existing = Lead::where('external_id', $externalId)->first()) {
            return ['lead' => $existing, 'duplicate' => true];
        }

        if ($recent = $this->findRecentDuplicate($data)) {
            $recent->update([
                'message' => $this->appendMessage($recent->message, $data['message']),
                'external_id' => $recent->external_id ?: $externalId,
            ]);

            return ['lead' => $recent, 'duplicate' => true];
        }

        $lead = Lead::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'message' => $data['message'],
            'source' => $data['source'] ?? 'website',
            'source_url' => $data['source_url'] ?? null,
            'external_id' => $externalId,
            // A lead must be saved even if classification itself blows up
            // (e.g. shell_exec disabled on shared hosting) — JobClassifier
            // already falls back internally, but this is the last line of
            // defense: classification failing must never cost the lead.
            'job_type' => $this->classifyOrNull($data['message']),
        ]);

        app(WorkflowEngine::class)->startAllFor('lead_created', $lead);

        return ['lead' => $lead, 'duplicate' => false];
    }

    /**
     * A lead with the same email or phone created in the last
     * DEDUPE_WINDOW_MINUTES is treated as the same inquiry (a contact-form
     * double-submit, a webhook retry without an external_id, etc.) — never
     * matches on an empty email/phone, since every lead with a null email
     * would otherwise "duplicate" every other one.
     */
    private function findRecentDuplicate(array $data): ?Lead
    {
        $since = Carbon::now()->subMinutes(self::DEDUPE_WINDOW_MINUTES);

        if (!empty($data['email'])) {
            $match = Lead::where('email', $data['email'])
                ->where('created_at', '>=', $since)
                ->latest()
                ->first();

            if ($match) {
                return $match;
            }
        }

        if (!empty($data['phone'])) {
            return Lead::where('phone', $data['phone'])
                ->where('created_at', '>=', $since)
                ->latest()
                ->first();
        }

        return null;
    }

    private function classifyOrNull(string $message): ?string
    {
        try {
            return $this->classifier->classify($message);
        } catch (\Throwable $e) {
            Log::warning('Lead job classification failed; saving lead unclassified', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function appendMessage(string $existing, string $incoming): string
    {
        $incoming = trim($incoming);

        if ($incoming === '') {
            return $existing;
        }

        return trim($existing) . "\n\n--- " . now()->toDayDateTimeString() . " ---\n" . $incoming;
    }
}
