<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Support\Facades\Gate;

/**
 * Base for every portal controller. Portal auth runs on the `customer`
 * guard, which Laravel's Gate::authorize() does NOT check automatically
 * (it resolves the *default* guard's user) — so every portal controller
 * must route authorization through authorizeCustomer() here rather than
 * the framework's own $this->authorize(), or policy checks would silently
 * run against a null/staff user instead of the logged-in customer.
 */
abstract class PortalController extends Controller
{
    protected function customer(): Customer
    {
        return auth('customer')->user();
    }

    protected function authorizeCustomer(string $ability, $model): void
    {
        abort_unless(Gate::forUser($this->customer())->allows($ability, $model), 403);
    }
}
