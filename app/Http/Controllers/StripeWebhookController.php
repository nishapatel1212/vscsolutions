<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;

class StripeWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $secret = config('payments.stripe.webhook_secret');

        if (empty($secret)) {
            return response()->json(['error' => 'Stripe webhook not configured'], 503);
        }

        try {
            $event = Webhook::constructEvent(
                $request->getContent(),
                $request->header('Stripe-Signature', ''),
                $secret
            );
        } catch (SignatureVerificationException|\UnexpectedValueException $e) {
            return response()->json(['error' => 'Invalid signature'], Response::HTTP_BAD_REQUEST);
        }

        if ($event->type !== 'checkout.session.completed') {
            return response()->json(['status' => 'ignored']);
        }

        $this->recordPayment($event);

        return response()->json(['status' => 'ok']);
    }

    private function recordPayment($event): void
    {
        // Idempotent: a given Stripe event is only ever recorded once.
        if (Payment::where('stripe_event_id', $event->id)->exists()) {
            return;
        }

        $session = $event->data->object;
        $invoiceId = $session->metadata->invoice_id ?? null;

        if (!$invoiceId) {
            return;
        }

        $invoice = Quote::where('type', 'invoice')->find($invoiceId);

        if (!$invoice) {
            return;
        }

        $amount = ($session->amount_total ?? 0) / 100;

        Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => $amount,
            'method' => 'stripe',
            'reference' => $session->payment_intent ?? $session->id,
            'paid_at' => now(),
            'recorded_by' => null,
            'stripe_event_id' => $event->id,
        ]);

        $invoice->refresh();
        if ($invoice->balance_remaining <= 0 && $invoice->status !== 'paid') {
            $invoice->update(['status' => 'paid']);
        }
    }
}
