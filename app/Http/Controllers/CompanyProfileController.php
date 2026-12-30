<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use Illuminate\Http\Request;

class CompanyProfileController extends Controller
{
    public function edit()
    {
        $company = CompanySetting::current();

        return view('admin_panel.settings.company_profile.edit', compact('company'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'company_name' => 'required|string|max:255',
            'abn' => 'nullable|string|max:255',
            'rec_number' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'service_area' => 'nullable|string|max:1000',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:255',
            'electrician_name' => 'nullable|string|max:255',
            'insurance_line' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'bank_account_name' => 'nullable|string|max:255',
            'bank_bsb' => 'nullable|string|max:50',
            'bank_account_number' => 'nullable|string|max:50',
            'payment_reference_note' => 'nullable|string|max:255',
            'default_payment_terms_days' => 'nullable|integer|min:0|max:365',
            'quote_valid_days' => 'nullable|integer|min:1|max:365',
            'logo_path' => 'nullable|string|max:255',
            'logo_dark_path' => 'nullable|string|max:255',
            'favicon_path' => 'nullable|string|max:255',
            'favicon_upload' => 'nullable|file|mimes:png,ico|max:1024',
            'marketing_daily_cap' => 'nullable|integer|min:1|max:10000',
            'marketing_footer_text' => 'nullable|string|max:2000',
        ]);

        $data = $request->except('favicon_upload');

        if ($request->hasFile('favicon_upload')) {
            $data['favicon_path'] = $this->storeFaviconUpload($request->file('favicon_upload'));
        }

        $company = CompanySetting::current();

        if ($company->exists) {
            $company->update($data);
        } else {
            CompanySetting::create($data);
        }

        return redirect()->route('settings.company-profile.edit')->with('success', 'Company profile updated successfully.');
    }

    /**
     * Saved directly under public/images/logo/ — same convention as
     * logo_path/logo_dark_path, which are plain public/ paths, not the
     * storage/app/public symlink.
     */
    private function storeFaviconUpload($file): string
    {
        $filename = 'favicon-custom-' . time() . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('images/logo'), $filename);

        return 'images/logo/' . $filename;
    }
}
