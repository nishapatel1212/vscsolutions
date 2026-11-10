<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Like the framework's RedirectIfAuthenticated, but redirects to the portal
 * dashboard, not RouteServiceProvider::HOME (which is the staff dashboard —
 * using the stock `guest:customer` middleware would bounce an already-
 * logged-in customer straight into a 403 on a staff-only route).
 */
class RedirectIfPortalAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('customer')->check()) {
            return redirect()->route('portal.dashboard');
        }

        return $next($request);
    }
}
