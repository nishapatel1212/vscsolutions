<?php

namespace App\Services\Marketing;

use App\Mail\Marketing\ConfirmSubscriptionMail;
use App\Models\MarketingContact;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Double opt-in: a POST /api/marketing/subscribe submission never
 * subscribes a contact outright — it creates/updates them as `pending` and
 * emails a confirm link. Only clicking that link (confirmSubscription)
 * flips them to `subscribed`. This is what makes consent_type=express
 * defensible under the Spam Act — we can point to the confirmation click,
 * not just a form submission that could've been someone else's address.
 */
class MarketingSubscriptionService
{
    public function subscribe(array $data): MarketingContact
    {
        $contact = MarketingContact::updateOrCreate(
            ['email' => $data['email']],
            [
                'first_name' => $data['name'] ?? null,
                'consent_type' => $data['consent_type'],
                'consent_source' => $data['consent_source'],
                'consent_note' => $data['source_url'] ?? null,
                'consented_at' => $data['consented_at'] ?? now(),
                'status' => 'pending',
                'confirm_token' => Str::random(40),
            ]
        );

        $this->sendConfirmEmail($contact);

        return $contact;
    }

    public function confirm(string $token): ?MarketingContact
    {
        $contact = MarketingContact::where('confirm_token', $token)->first();

        if (!$contact) {
            return null;
        }

        $contact->update([
            'status' => 'subscribed',
            'consented_at' => $contact->consented_at ?? now(),
            'confirm_token' => null,
        ]);

        return $contact;
    }

    public function unsubscribe(string $token): ?MarketingContact
    {
        $contact = MarketingContact::where('unsubscribe_token', $token)->first();

        if (!$contact) {
            return null;
        }

        $contact->update(['status' => 'unsubscribed']);

        return $contact;
    }

    private function sendConfirmEmail(MarketingContact $contact): void
    {
        try {
            Mail::to($contact->email)->send(new ConfirmSubscriptionMail($contact));
        } catch (\Throwable $e) {
            // The contact row is still saved either way — a mail outage
            // must never turn into a failed subscribe request.
            Log::warning('Failed to send marketing subscription confirm email', [
                'contact_id' => $contact->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
