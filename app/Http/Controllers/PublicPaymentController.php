<?php

namespace App\Http\Controllers;

use App\Contracts\PaymentGateway;
use App\Models\Quote;
use Illuminate\Http\Request;

class PublicPaymentController extends Controller
{
    /**
     * Public "Pay online" page for an invoice — reached only via a signed
     * URL (see routes/web.php, {{payment_link}} placeholder), never behind
     * auth since the customer isn't logged in. The signature is checked
     * here (not via the 'signed' route middleware) so an expired/invalid
     * link renders a friendly "contact us" page instead of a raw 403.
     */
    public function show(Request $request, $invoice, PaymentGateway $gateway)
    {
        if (!$request->hasValidSignature()) {
            return response()->view('public.pay-expired', [], 403);
        }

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
