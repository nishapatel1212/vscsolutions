<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentGateway;
use App\Models\Quote;

class PublicPaymentController extends Controller
{
    /**
     * Public "Pay online" page for an invoice — reached only via a signed
     * URL (see routes/web.php, {{payment_link}} placeholder), never behind
     * auth since the customer isn't logged in.
     */
    public function show($invoice, PaymentGateway $gateway)
    {
        $invoice = Quote::with('items')->findOrFail($invoice);

        if ($invoice->type !== 'invoice') {
            abort(404);
        }

        $details = $gateway->paymentDetails($invoice);

        return view('public.pay', [
            'invoice' => $invoice,
            'gateway' => $gateway,
            'details' => $details,
        ]);
    }
}
