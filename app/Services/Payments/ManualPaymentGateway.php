<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGateway;
use App\Models\Quote;

/**
 * Default payment gateway — no online checkout. The pay-online page just
 * shows the company's bank details (from company()) so the customer can
 * pay by bank transfer, same as the details already printed on the PDF.
 */
class ManualPaymentGateway implements PaymentGateway
{
    public function supportsOnlineCheckout(): bool
    {
        return false;
    }

    public function paymentDetails(Quote $invoice): array
    {
        return [
            'bank_name' => company('bank_name'),
            'bank_account_name' => company('bank_account_name'),
            'bank_bsb' => company('bank_bsb'),
            'bank_account_number' => company('bank_account_number'),
            'payment_reference_note' => company('payment_reference_note'),
        ];
    }
}
