<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\ServiceJob;

class ServiceJobPolicy
{
    public function portalView(Customer $customer, ServiceJob $job): bool
    {
        return $job->customer_id !== null && $job->customer_id === $customer->id;
    }
}
