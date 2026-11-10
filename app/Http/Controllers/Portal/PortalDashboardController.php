<?php

namespace App\Http\Controllers\Portal;

use App\Models\Quote;
use App\Models\ServiceJob;

class PortalDashboardController extends PortalController
{
    public function index()
    {
        $customer = $this->customer();

        $upcomingJobs = ServiceJob::where('customer_id', $customer->id)
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->orderBy('scheduled_date')
            ->limit(5)
            ->get();

        $openQuotes = Quote::where('customer_id', $customer->id)
            ->where('type', 'quote')
            ->where('status', 'sent')
            ->latest('sent_at')
            ->limit(5)
            ->get();

        $unpaidInvoices = Quote::where('customer_id', $customer->id)
            ->where('type', 'invoice')
            ->with('payments')
            ->get()
            ->filter(fn (Quote $invoice) => $invoice->balance_remaining > 0)
            ->take(5);

        return view('portal.dashboard', compact('upcomingJobs', 'openQuotes', 'unpaidInvoices'));
    }
}
