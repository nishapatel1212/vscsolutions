<?php

namespace App\Http\Controllers\Portal;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PortalInviteController extends PortalController
{
    public function show(Request $request, Customer $customer)
    {
        if (!$request->hasValidSignature()) {
            return response()->view('portal.auth.invite-expired', [], 403);
        }

        // The signed link is valid for 30 days, but it should only ever be
        // usable to complete setup once — re-visiting a stale/forwarded copy
        // after the account already has a password must not re-open the
        // "set a password" form, which would otherwise let that old link go
        // on resetting the account's password indefinitely.
        if ($customer->password !== null) {
            return redirect()->route('portal.login')->with('status', 'This account is already set up. Please log in.');
        }

        return view('portal.auth.invite-accept', ['customer' => $customer]);
    }

    public function store(Request $request, Customer $customer)
    {
        if (!$request->hasValidSignature()) {
            return response()->view('portal.auth.invite-expired', [], 403);
        }

        if ($customer->password !== null) {
            return redirect()->route('portal.login')->with('status', 'This account is already set up. Please log in.');
        }

        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Clicking a link sent to their email is itself proof of ownership.
        $customer->forceFill([
            'password' => Hash::make($request->input('password')),
            'email_verified_at' => now(),
        ])->save();

        return redirect()->route('portal.login')->with('status', 'Your portal account is ready. Please log in.');
    }
}
