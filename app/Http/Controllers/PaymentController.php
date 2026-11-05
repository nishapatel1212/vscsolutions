<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    /**
     * Record a manual payment (cash / bank transfer / card) against an
     * invoice. Stripe payments are recorded by StripeWebhookController
     * instead, never through this form.
     */
    public function store(Request $request, $id)
    {
        $invoice = Quote::findOrFail($id);

        if ($invoice->type !== 'invoice') {
            abort(404);
        }

        $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:' . max($invoice->balance_remaining, 0.01)],
            'method' => ['required', 'in:cash,bank_transfer,card'],
            'reference' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ], [
            'amount.max' => 'Payment amount cannot exceed the outstanding balance of $' . number_format($invoice->balance_remaining, 2) . '.',
        ]);

        Payment::create([
            'invoice_id' => $invoice->id,
            'amount' => $request->amount,
            'method' => $request->method,
            'reference' => $request->reference,
            'paid_at' => $request->paid_at,
            'recorded_by' => Auth::id(),
            'notes' => $request->notes,
        ]);

        $invoice->refresh();
        if ($invoice->balance_remaining <= 0 && $invoice->status !== 'paid') {
            $invoice->update(['status' => 'paid']);
        }

        return redirect()->route('quote.showInvoice', $invoice->id)
            ->with('success', 'Payment of $' . number_format($request->amount, 2) . ' recorded.');
    }
}
