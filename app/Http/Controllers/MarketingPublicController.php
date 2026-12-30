<?php

namespace App\Http\Controllers;

use App\Services\Marketing\MarketingSubscriptionService;

/**
 * The two plain-browser links that appear inside marketing emails
 * themselves (confirm-subscription, unsubscribe) — no auth, found by an
 * unguessable per-contact token.
 */
class MarketingPublicController extends Controller
{
    public function __construct(private readonly MarketingSubscriptionService $service)
    {
    }

    public function confirm(string $token)
    {
        $contact = $this->service->confirm($token);

        return view('public.marketing-confirm', ['contact' => $contact]);
    }

    public function unsubscribe(string $token)
    {
        $contact = $this->service->unsubscribe($token);

        return view('public.marketing-unsubscribe', ['contact' => $contact]);
    }
}
