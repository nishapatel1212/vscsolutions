<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\SafetyCheckReport;

class SafetyCheckReportPolicy
{
    public function portalView(Customer $customer, SafetyCheckReport $report): bool
    {
        return $report->customer_id !== null && $report->customer_id === $customer->id;
    }
}
