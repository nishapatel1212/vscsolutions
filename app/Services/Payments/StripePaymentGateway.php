<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Models\Quote;
use Stripe\Checkout\Session;
use Stripe\StripeClient;

/**
 * Creates a Stripe Checkout session for the invoice balance. Requires
 * STRIPE_KEY / STRIPE_SECRET / STRIPE_WEBHOOK_SECRET in .env and
 * PAYMENTS_DRIVER=stripe (see config/payments.php). The actual payment is
 * recorded when Stripe calls the /webhooks/stripe endpoint, not here.
 */
class StripePaymentGateway implements PaymentGateway
{
    public function supportsOnlineCheckout(): bool
    {
        return true;
    }

    public function paymentDetails(Quote $invoice): array
    {
        $balance = $invoice->balance_remaining;

        if ($balance <= 0) {
            return ['checkout_url' => null];
        }

        $client = new StripeClient(config('payments.stripe.secret'));

        /** @var Session $session */
        $session = $client->checkout->sessions->create([
            'mode' => 'payment',
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => 'aud',
                    'unit_amount' => (int) round($balance * 100),
                    'product_data' => [
                        'name' => 'Invoice ' . $invoice->quote_number . ' — ' . company('company_name'),
                    ],
                ],
                'quantity' => 1,
            ]],
            'metadata' => [
                'invoice_id' => (string) $invoice->id,
                // Checked against the webhook's session.amount_total so a
                // tampered/duplicated session can't record a different
                // amount than what was actually requested (see
                // StripeWebhookController).
                'expected_amount_cents' => (string) (int) round($balance * 100),
            ],
            'success_url' => request()->fullUrlWithQuery(['paid' => 1]),
            'cancel_url' => request()->fullUrl(),
        ]);

        return ['checkout_url' => $session->url];
    }
}
