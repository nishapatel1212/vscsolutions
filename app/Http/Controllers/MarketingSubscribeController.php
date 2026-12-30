<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ValidatesLeadWebhookKey;
use App\Services\Marketing\MarketingSubscriptionService;
use Illuminate\Http\Request;

/**
 * POST /api/marketing/subscribe — server-to-server, same shared
 * X-Lead-Api-Key secret as the lead/worker webhooks (a website signup form
 * posting server-side, not a browser). GET /subscribe/confirm/{token} and
 * GET /unsubscribe/{token} (see MarketingPublicController) are the two
 * plain browser-facing links that actually appear in emails.
 */
class MarketingSubscribeController extends Controller
{
    use ValidatesLeadWebhookKey;

    public function __construct(private readonly MarketingSubscriptionService $service)
    {
    }

    public function store(Request $request)
    {
        if (!$this->hasValidApiKey($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'name' => 'nullable|string|max:255',
            'consent_type' => 'required|in:express,inferred_relationship,inferred_published',
            'consent_source' => 'required|string|max:255',
            'source_url' => 'nullable|string|max:500',
            'ip' => 'nullable|ip',
            'consented_at' => 'nullable|date',
        ]);

        $validated['consent_note'] = $validated['source_url'] ?? null;
        $validated['consented_at'] = $validated['consented_at'] ?? now();

        $contact = $this->service->subscribe($validated);

        return response()->json([
            'success' => true,
            'id' => $contact->id,
            'message' => "A confirmation email has been sent to {$contact->email}.",
        ], 201);
    }
}
