<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

/**
 * Shared auth for every server-to-server webhook that reuses the lead
 * intake secret (X-Lead-Api-Key, config('services.lead_webhook.key')) —
 * currently LeadWebhookController and WorkerWebhookController. A missing
 * config value always rejects, so forgetting to set LEAD_WEBHOOK_KEY fails
 * closed instead of open.
 */
trait ValidatesLeadWebhookKey
{
    protected function hasValidApiKey(Request $request): bool
    {
        $expected = (string) config('services.lead_webhook.key');
        $provided = (string) $request->header('X-Lead-Api-Key', '');

        return $expected !== '' && hash_equals($expected, $provided);
    }
}
