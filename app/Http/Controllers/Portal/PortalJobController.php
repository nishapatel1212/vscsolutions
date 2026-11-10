<?php

namespace App\Http\Controllers\Portal;

use App\Models\ServiceJob;

class PortalJobController extends PortalController
{
    public function index()
    {
        $customerId = $this->customer()->id;

        $upcoming = ServiceJob::where('customer_id', $customerId)
            ->whereDate('scheduled_date', '>=', now()->toDateString())
            ->orderBy('scheduled_date')
            ->get();

        $past = ServiceJob::where('customer_id', $customerId)
            ->whereDate('scheduled_date', '<', now()->toDateString())
            ->orderByDesc('scheduled_date')
            ->get();

        return view('portal.jobs.index', compact('upcoming', 'past'));
    }
}
