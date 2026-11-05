<?php

namespace App\Contracts;

use App\Models\Quote;

interface PaymentGateway
{
    /**
     * Whether this gateway supports redirecting to an online checkout.
     * False for the manual gateway, which just displays bank details.
     */
    public function supportsOnlineCheckout(): bool;

    /**
     * Build whatever data the public pay-online view needs to render this
     * gateway's payment option for the given invoice (bank details, a
     * Stripe Checkout URL, etc).
     *
     * @return array<string, mixed>
     */
    public function paymentDetails(Quote $invoice): array;
}
