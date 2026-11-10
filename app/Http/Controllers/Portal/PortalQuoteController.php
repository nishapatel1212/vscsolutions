<?php

namespace App\Http\Controllers\Portal;

use App\Models\Quote;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PortalQuoteController extends PortalController
{
    public function index()
    {
        $quotes = Quote::where('customer_id', $this->customer()->id)
            ->where('type', 'quote')
            ->latest('quote_date')
            ->get();

        return view('portal.quotes.index', compact('quotes'));
    }

    public function show(Quote $quote)
    {
        $this->authorizeCustomer('portalView', $quote);

        $quote->load('items');

        return view('portal.quotes.show', compact('quote'));
    }

    public function pdf(Quote $quote)
    {
        $this->authorizeCustomer('portalView', $quote);

        $quote->load('items');
        $pdf = Pdf::loadView('admin_panel.quote.quote-pdf', compact('quote'))->setPaper('a4', 'portrait');

        return $pdf->download('Quote-' . $quote->quote_number . '.pdf');
    }

    public function accept(Quote $quote)
    {
        $this->authorizeCustomer('portalView', $quote);

        if ($quote->status !== 'sent') {
            return back()->with('error', 'Only a sent quote can be accepted.');
        }

        $quote->markAccepted(null, 'portal');

        $this->notifyAdmin($quote, 'accepted');

        return back()->with('success', 'Quote accepted — thank you.');
    }

    public function decline(Quote $quote)
    {
        $this->authorizeCustomer('portalView', $quote);

        if ($quote->status !== 'sent') {
            return back()->with('error', 'Only a sent quote can be declined.');
        }

        $quote->markDeclined(null, 'portal');

        $this->notifyAdmin($quote, 'declined');

        return back()->with('success', 'Quote declined.');
    }

    private function notifyAdmin(Quote $quote, string $action): void
    {
        $adminEmail = company('email');

        Log::info("Quote {$quote->quote_number} {$action} via portal", [
            'quote_id' => $quote->id,
            'customer_id' => $this->customer()->id,
        ]);

        if ($adminEmail) {
            Mail::raw(
                "Quote {$quote->quote_number} was just {$action} by {$this->customer()->name} via the customer portal.",
                function ($message) use ($adminEmail, $quote, $action) {
                    $message->to($adminEmail)->subject("Quote {$quote->quote_number} {$action} via portal");
                }
            );
        }
    }
}
