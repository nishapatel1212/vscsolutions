<?php

// app/Http/Controllers/CustomerController.php
namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = Customer::withCount('quotes')->latest('id')->get();
        return view('admin_panel.customers.index', compact('customers'));
    }

    public function create()
    {
        return view('admin_panel.customers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        Customer::create($request->all());

        return redirect()->route('customer.index')->with('success', 'Customer added successfully.');
    }

    public function edit($id)
    {
        $data = Customer::findOrFail($id);
        return view('admin_panel.customers.edit', compact('data'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $customer = Customer::findOrFail($id);
        $customer->update($request->all());

        return redirect()->route('customer.index')->with('success', 'Customer updated successfully.');
    }

    public function show($id)
    {
        $customer = Customer::with('quotes')->findOrFail($id);
        return view('admin_panel.customers.show', compact('customer'));
    }

    public function destroy($id)
    {
        Customer::findOrFail($id)->delete();
        return redirect()->route('customer.index')->with('success', 'Customer deleted.');
    }

    /**
     * "Invite to portal" — emails a signed link to set a password. No-op
     * (with a clear message) if the customer has no email or already has
     * an active portal account.
     */
    public function invite($id)
    {
        $customer = Customer::findOrFail($id);

        if (empty($customer->email)) {
            return back()->with('error', 'This customer has no email address on file.');
        }

        if ($customer->portal_status === 'active') {
            return back()->with('error', 'This customer already has an active portal account.');
        }

        $customer->forceFill(['portal_invited_at' => now()])->save();
        $customer->notify(new \App\Notifications\CustomerPortalInviteNotification());

        return back()->with('success', 'Portal invite sent to ' . $customer->email . '.');
    }
}
