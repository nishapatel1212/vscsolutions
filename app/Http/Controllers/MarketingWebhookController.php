<?php

namespace App\Http\Controllers;

use App\Models\MarketingSend;
use App\Services\LeadIntakeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * POST /api/marketing/brevo-webhook/{secret} — Brevo's free plan doesn't
 * support a custom auth header on webhooks, so the shared secret is a URL
 * path segment instead (MARKETING_WEBHOOK_SECRET), checked with
 * hash_equals() same as every other secret in this app.
 *
 * Brevo batches events as either a single object or an array of objects
 * (depends on the webhook's own batching setting), each shaped roughly
 * like {event, message-id, email, link?}. See
 * https://developers.brevo.com/docs/transactional-webhooks.
 */
class MarketingWebhookController extends Controller
{
    private const EVENT_STATUS_MAP = [
        'delivered' => 'sent',
        'opened' => 'opened',
        'click' => 'clicked',
        'hard_bounce' => 'bounced',
        'soft_bounce' => 'bounced',
        'unsubscribed' => 'unsubscribed',
        'spam' => 'complained',
    ];

    public function __construct(private readonly LeadIntakeService $leadIntake)
    {
    }

    public function handle(Request $request, string $secret)
    {
        $expected = (string) config('services.brevo.webhook_secret');

        if ($expected === '' || !hash_equals($expected, $secret)) {
            return response()->json(['success' => false], 401);
        }

        $events = $request->all();
        $events = array_is_list($events) ? $events : [$events];

        foreach ($events as $event) {
            $this->applyEvent($event);
        }

        return response()->json(['success' => true]);
    }

    private function applyEvent(array $event): void
    {
        $brevoEvent = $event['event'] ?? null;
        $messageId = $event['message-id'] ?? $event['messageId'] ?? null;
        $newStatus = self::EVENT_STATUS_MAP[$brevoEvent] ?? null;

        if (!$messageId || !$newStatus) {
            return;
        }

        $send = MarketingSend::where('brevo_message_id', $messageId)->first();

        if (!$send) {
            return;
        }

        // A send that already clicked/opened shouldn't be downgraded back
        // to a plain "sent" by a late-arriving "delivered" event.
        $rank = ['sent' => 1, 'opened' => 2, 'clicked' => 3, 'bounced' => 3, 'unsubscribed' => 3, 'complained' => 3];
        if (($rank[$newStatus] ?? 0) >= ($rank[$send->status] ?? 0)) {
            $send->update(['status' => $newStatus]);
        }

        if ($newStatus === 'unsubscribed' || $newStatus === 'complained') {
            $send->contact?->update(['status' => $newStatus === 'unsubscribed' ? 'unsubscribed' : 'complained']);
        }

        if ($newStatus === 'clicked') {
            $this->createLeadFromClick($send, $event);
        }
    }

    /**
     * A recipient clicking a link in a campaign is a strong buying signal
     * — surface it as a Lead the same way any other inbound inquiry would
     * be, rather than it only ever showing up buried in a campaign report.
     */
    private function createLeadFromClick(MarketingSend $send, array $event): void
    {
        $contact = $send->contact;

        if (!$contact) {
            return;
        }

        try {
            $this->leadIntake->ingest([
                'name' => $contact->first_name ?: $contact->email,
                'email' => $contact->email,
                'phone' => $contact->phone,
                'message' => 'Clicked a link in marketing campaign "' . $send->campaign?->name . '": ' . ($event['link'] ?? $event['url'] ?? ''),
                'source' => 'email_campaign',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to create lead from campaign click', ['error' => $e->getMessage()]);
        }
    }
}
