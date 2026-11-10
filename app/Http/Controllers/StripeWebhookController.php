<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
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

        if (($session->payment_status ?? null) !== 'paid') {
            Log::warning('Stripe webhook: ignoring session with payment_status != paid', ['event_id' => $event->id, 'payment_status' => $session->payment_status ?? null]);

            return;
        }

        if (strtolower($session->currency ?? '') !== 'aud') {
            Log::warning('Stripe webhook: ignoring session with unexpected currency', ['event_id' => $event->id, 'currency' => $session->currency ?? null]);

            return;
        }

        $invoiceId = $session->metadata->invoice_id ?? null;

        if (!$invoiceId) {
            Log::warning('Stripe webhook: session has no invoice_id metadata', ['event_id' => $event->id]);

            return;
        }

        $invoice = Quote::where('type', 'invoice')->find($invoiceId);

        if (!$invoice) {
            Log::warning('Stripe webhook: invoice from metadata not found', ['event_id' => $event->id, 'invoice_id' => $invoiceId]);

            return;
        }

        $amount = ($session->amount_total ?? 0) / 100;

        $expectedCents = isset($session->metadata->expected_amount_cents) ? (int) $session->metadata->expected_amount_cents : null;

        if ($expectedCents !== null && (int) $session->amount_total !== $expectedCents) {
            Log::warning('Stripe webhook: amount_total does not match the amount requested at checkout', [
                'event_id' => $event->id,
                'invoice_id' => $invoice->id,
                'amount_total' => $session->amount_total ?? null,
                'expected_amount_cents' => $expectedCents,
            ]);

            return;
        }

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
