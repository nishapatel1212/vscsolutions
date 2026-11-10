<?php

namespace App\Http\Controllers\Portal;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PortalPasswordResetController extends PortalController
{
    public function showForgot()
    {
        return view('portal.auth.forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        Password::broker('customers')->sendResetLink($request->only('email'));

        // Always the same response — don't reveal whether the email exists.
        return back()->with('status', 'If that email has a portal account, we\'ve sent a password reset link.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('portal.auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::broker('customers')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($customer, $password) {
                $customer->forceFill(['password' => Hash::make($password)])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('portal.login')->with('status', 'Your password has been reset. You can now log in.');
        }

        return back()->withErrors(['email' => __($status)]);
    }
}
