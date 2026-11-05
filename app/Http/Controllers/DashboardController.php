<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $now = Carbon::now('Australia/Melbourne');

        // Only count actual quotes, not invoices
        $totalQuotes = Quote::where('type', '!=', 'invoice')->count();

        $monthlyQuotes = Quote::where('type', '!=', 'invoice')
            ->whereYear('quote_date', $now->year)
            ->whereMonth('quote_date', $now->month)
            ->count();

        $totalQuoteValue = Quote::where('type', '!=', 'invoice')->sum('total');

        // Recent quotes, each with its invoice (if any) eager loaded
        $recentQuotes = Quote::with('invoiceCopy')
            ->where('type', '!=', 'invoice')
            ->latest('id')
            ->take(5)
            ->get();

        $unsettledInvoices = Quote::with('payments')
            ->where('type', 'invoice')
            ->where('status', '!=', 'paid')
            ->get();

        $outstandingTotal = 0;
        $overdueTotal = 0;

        foreach ($unsettledInvoices as $invoice) {
            if ($invoice->balance_remaining <= 0) {
                continue;
            }

            $outstandingTotal += $invoice->balance_remaining;

            if ($invoice->payment_status === 'overdue') {
                $overdueTotal += $invoice->balance_remaining;
            }
        }

        return view(
            'admin_panel.dashboard',
            compact(
                'totalQuotes',
                'monthlyQuotes',
                'totalQuoteValue',
                'recentQuotes',
                'outstandingTotal',
                'overdueTotal'
            )
        );
    }
}
