<?php

namespace App\Http\Controllers;

use App\Services\LeadIntakeService;
use Illuminate\Http\Request;

/**
 * Server-to-server inquiry intake for the marketing site's contact form.
 * Unlike POST /api/leads (the browser-facing endpoint the old widget and a
 * plain HTML form post to directly), this one is meant for a form plugin
 * that can only submit server-side (e.g. WordPress MetForm's webhook
 * action) — authenticated by a shared secret header rather than CORS/a
 * honeypot, since there's no browser in the loop to spoof either of those.
 */
class LeadWebhookController extends Controller
{
    public function __construct(private readonly LeadIntakeService $intake)
    {
    }

    public function store(Request $request)
    {
        if (!$this->hasValidApiKey($request)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 401);
        }

        $validated = validator($request->all(), [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'subject' => 'nullable|string|max:255',
            'message' => 'nullable|string|max:2000',
            'source' => 'nullable|string|max:100',
            'source_url' => 'nullable|string|max:500',
            'external_id' => 'nullable|string|max:255',
        ]);

        $validated->after(function ($validator) use ($request) {
            if (!$request->filled('phone') && !$request->filled('email')) {
                $validator->errors()->add('phone', 'Either phone or email is required.');
            }
        });

        if ($validated->fails()) {
            return response()->json(['success' => false, 'errors' => $validated->errors()], 422);
        }

        $message = trim(collect([$request->subject, $request->message])->filter()->implode("\n\n"));

        $result = $this->intake->ingest([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'message' => $message !== '' ? $message : '(no message)',
            'source' => $request->source ?: 'website_contact_form',
            'source_url' => $request->source_url,
            'external_id' => $request->external_id,
        ]);

        return response()->json([
            'success' => true,
            'lead_id' => $result['lead']->id,
            'duplicate' => $result['duplicate'],
        ], $result['duplicate'] ? 200 : 201);
    }

    private function hasValidApiKey(Request $request): bool
    {
        $expected = (string) config('services.lead_webhook.key');
        $provided = (string) $request->header('X-Lead-Api-Key', '');

        return $expected !== '' && hash_equals($expected, $provided);
    }
}
