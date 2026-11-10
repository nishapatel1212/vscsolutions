<?php

namespace App\Http\Controllers\Portal;

use App\Models\Customer;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class PortalAuthController extends PortalController
{
    public function showLogin()
    {
        return view('portal.auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $throttleKey = Str::lower($request->input('email')) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts('portal-login:' . $throttleKey, 5)) {
            return back()->withErrors(['email' => 'Too many login attempts. Please try again in a minute.']);
        }

        if (!Auth::guard('customer')->attempt($request->only('email', 'password'), $request->boolean('remember'))) {
            RateLimiter::hit('portal-login:' . $throttleKey, 60);

            return back()->withErrors(['email' => 'Those credentials don\'t match our records.'])->onlyInput('email');
        }

        RateLimiter::clear('portal-login:' . $throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('portal.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }

    public function showRegister()
    {
        return view('portal.auth.register');
    }

    /**
     * Matching email -> turn the existing Customer into a portal account,
     * require verification. Non-matching email -> create a Lead (not a
     * Customer/portal account), never a Customer. Both paths show the exact
     * same generic response, so the response itself can't be used to probe
     * whether an email is a known customer.
     */
    public function register(Request $request)
    {
        $throttleKey = 'portal-register:' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return back()->withErrors(['email' => 'Too many attempts. Please try again in a minute.']);
        }

        RateLimiter::hit($throttleKey, 60);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $customer = Customer::whereRaw('LOWER(email) = ?', [Str::lower($request->input('email'))])->first();

        // Only wire up a password if this customer has no portal account yet
        // (no password set) — otherwise registering with a known email would
        // silently overwrite an existing customer's password and hand their
        // portal account to whoever submitted the form, since nothing here
        // proves the submitter owns that inbox. An already-registered
        // customer gets the same generic response either way (see class
        // doc), just without any account state actually changing.
        if ($customer && !$customer->password) {
            $customer->forceFill([
                'password' => Hash::make($request->input('password')),
            ])->save();

            $customer->sendEmailVerificationNotification();
        } elseif (!$customer) {
            Lead::create([
                'name' => $request->input('name'),
                'email' => $request->input('email'),
                'message' => 'Self-registered via the customer portal — no matching customer account found.',
                'source' => 'portal_registration',
                'status' => 'new',
            ]);
        }

        return view('portal.auth.register-done');
    }
}
