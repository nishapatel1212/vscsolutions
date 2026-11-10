<?php

namespace App\Http\Controllers\Portal;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class PortalVerificationController extends PortalController
{
    public function notice()
    {
        if ($this->customer() && $this->customer()->hasVerifiedEmail()) {
            return redirect()->route('portal.dashboard');
        }

        return view('portal.auth.verify-email');
    }

    public function verify(Request $request, $id, $hash)
    {
        $customer = Customer::findOrFail($id);

        if (!hash_equals(sha1($customer->getEmailForVerification()), (string) $hash)) {
            abort(403);
        }

        if (!$request->hasValidSignature()) {
            return response()->view('portal.auth.invite-expired', [], 403);
        }

        if (!$customer->hasVerifiedEmail()) {
            $customer->markEmailAsVerified();
        }

        if (auth('customer')->check() && auth('customer')->id() === $customer->id) {
            return redirect()->route('portal.dashboard')->with('status', 'Email verified.');
        }

        return redirect()->route('portal.login')->with('status', 'Email verified. Please log in.');
    }

    public function resend(Request $request)
    {
        $throttleKey = 'portal-verify-resend:' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 6)) {
            return back()->withErrors(['email' => 'Too many attempts. Please try again shortly.']);
        }

        RateLimiter::hit($throttleKey, 60);

        if ($this->customer() && !$this->customer()->hasVerifiedEmail()) {
            $this->customer()->sendEmailVerificationNotification();
        }

        return back()->with('status', 'Verification link sent.');
    }
}
