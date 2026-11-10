<?php

namespace App\Http\Controllers\Portal;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PortalProfileController extends PortalController
{
    public function edit()
    {
        return view('portal.profile.edit', ['customer' => $this->customer()]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
        ]);

        $this->customer()->update($request->only('phone', 'address'));

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($request->input('current_password'), $this->customer()->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect.']);
        }

        $this->customer()->update(['password' => Hash::make($request->input('password'))]);

        return back()->with('success', 'Password updated.');
    }
}
