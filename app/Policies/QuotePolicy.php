<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\Quote;

class QuotePolicy
{
    public function portalView(Customer $customer, Quote $quote): bool
    {
        return $quote->customer_id !== null && $quote->customer_id === $customer->id;
    }
}
