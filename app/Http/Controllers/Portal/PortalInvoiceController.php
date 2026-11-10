<?php

namespace App\Http\Controllers\Portal;

use App\Models\Quote;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\URL;

class PortalInvoiceController extends PortalController
{
    public function index()
    {
        $invoices = Quote::where('customer_id', $this->customer()->id)
            ->where('type', 'invoice')
            ->with('payments')
            ->latest('quote_date')
            ->get();

        return view('portal.invoices.index', compact('invoices'));
    }

    public function show(Quote $invoice)
    {
        $this->authorizeCustomer('portalView', $invoice);

        $invoice->load(['items', 'payments']);

        return view('portal.invoices.show', compact('invoice'));
    }

    public function pdf(Quote $invoice)
    {
        $this->authorizeCustomer('portalView', $invoice);

        $invoice->load('items');
        $pdf = Pdf::loadView('admin_panel.quote.quote-pdf', ['quote' => $invoice])->setPaper('a4', 'portrait');

        return $pdf->download('Invoice-' . $invoice->quote_number . '.pdf');
    }

    /**
     * Reuses the existing public pay-online page (already handles gateway
     * selection correctly) rather than duplicating payment logic here.
     */
    public function pay(Quote $invoice)
    {
        $this->authorizeCustomer('portalView', $invoice);

        $url = URL::temporarySignedRoute('pay.show', now()->addDays(30), ['invoice' => $invoice->id]);

        return redirect($url);
    }
}
