<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Lead;
use App\Models\MarketingContact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MarketingContactController extends Controller
{
    public function index(Request $request)
    {
        $contacts = MarketingContact::when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->tag, fn($q) => $q->whereJsonContains('tags', $request->tag))
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($q) use ($request) {
                    $q->where('email', 'like', "%{$request->search}%")
                        ->orWhere('first_name', 'like', "%{$request->search}%")
                        ->orWhere('company_name', 'like', "%{$request->search}%");
                });
            })
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('admin_panel.marketing.contacts.index', compact('contacts'));
    }

    public function create()
    {
        return view('admin_panel.marketing.contacts.create');
    }

    public function store(Request $request)
    {
        $validated = $this->validatedContact($request);
        $validated['status'] = 'subscribed'; // manually added by staff — already have consent on file
        $validated['unsubscribe_token'] = Str::random(40);

        MarketingContact::create($validated);

        return redirect()->route('marketing.contacts.index')->with('success', 'Contact added.');
    }

    public function edit($id)
    {
        $contact = MarketingContact::findOrFail($id);

        return view('admin_panel.marketing.contacts.edit', compact('contact'));
    }

    public function update(Request $request, $id)
    {
        $contact = MarketingContact::findOrFail($id);
        $contact->update($this->validatedContact($request, $contact->id));

        return redirect()->route('marketing.contacts.index')->with('success', 'Contact updated.');
    }

    public function destroy($id)
    {
        MarketingContact::findOrFail($id)->delete();

        return redirect()->route('marketing.contacts.index')->with('success', 'Contact deleted.');
    }

    private function validatedContact(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255|unique:marketing_contacts,email' . ($ignoreId ? ",{$ignoreId}" : ''),
            'first_name' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'tags' => 'nullable|string|max:500',
            'consent_type' => 'required|in:express,inferred_relationship,inferred_published',
            'consent_source' => 'required|string|max:255',
            'consent_note' => 'nullable|string|max:500',
        ]);

        $validated['tags'] = $validated['tags']
            ? array_values(array_filter(array_map('trim', explode(',', $validated['tags']))))
            : [];
        $validated['consented_at'] = now();

        return $validated;
    }

    /**
     * One-click bulk import of every Customer/Lead with an email address,
     * consent_type=inferred_relationship (they're an existing business
     * relationship, not a cold sign-up) — skips anyone already present.
     */
    public function importFromCrm(Request $request)
    {
        $request->validate(['from' => 'required|in:customers,leads']);

        $existingEmails = MarketingContact::pluck('email')->map(fn($e) => strtolower($e))->flip();

        $rows = $request->from === 'customers'
            ? Customer::whereNotNull('email')->where('email', '!=', '')->get(['name', 'email', 'phone'])
            : Lead::whereNotNull('email')->where('email', '!=', '')->get(['name', 'email', 'phone']);

        $imported = 0;

        foreach ($rows as $row) {
            if (isset($existingEmails[strtolower($row->email)])) {
                continue;
            }

            MarketingContact::create([
                'email' => $row->email,
                'first_name' => $row->name,
                'phone' => $row->phone,
                'consent_type' => 'inferred_relationship',
                'consent_source' => 'Imported from ' . $request->from,
                'consented_at' => now(),
                'status' => 'subscribed',
                'unsubscribe_token' => Str::random(40),
            ]);

            $existingEmails[strtolower($row->email)] = true;
            $imported++;
        }

        return redirect()->route('marketing.contacts.index')->with('success', "Imported {$imported} contact(s) from {$request->from}.");
    }

    public function importCsvForm()
    {
        return view('admin_panel.marketing.contacts.import');
    }

    /**
     * Step 1: store the uploaded file and show the column-mapping form
     * with the detected headers.
     */
    public function importCsvPreview(Request $request)
    {
        $request->validate(['csv_file' => 'required|file|mimes:csv,txt|max:5120']);

        $path = $request->file('csv_file')->store('marketing-imports', 'local');
        $handle = fopen(Storage::disk('local')->path($path), 'r');
        $headers = fgetcsv($handle) ?: [];
        fclose($handle);

        Session::put('marketing_import_path', $path);

        return view('admin_panel.marketing.contacts.import-map', compact('headers'));
    }

    /**
     * Step 2: apply the chosen column mapping + the required consent
     * fields (applied to every row in this import) and create contacts,
     * skipping duplicates (already a contact) and unsubscribed emails.
     */
    public function importCsv(Request $request)
    {
        $validated = $request->validate([
            'email_column' => 'required|string',
            'first_name_column' => 'nullable|string',
            'company_name_column' => 'nullable|string',
            'phone_column' => 'nullable|string',
            'consent_type' => 'required|in:express,inferred_relationship,inferred_published',
            'consent_source' => 'required|string|max:255',
        ]);

        $path = Session::get('marketing_import_path');

        if (!$path || !Storage::disk('local')->exists($path)) {
            return redirect()->route('marketing.contacts.importCsvForm')->with('error', 'Import file expired — please upload again.');
        }

        $handle = fopen(Storage::disk('local')->path($path), 'r');
        $headers = fgetcsv($handle);

        $existingEmails = MarketingContact::pluck('email', 'email')->map(fn() => true);
        $unsubscribed = MarketingContact::where('status', 'unsubscribed')->pluck('email')->map(fn($e) => strtolower($e))->flip();

        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $row = array_combine($headers, $row);
            $email = trim($row[$validated['email_column']] ?? '');

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                continue;
            }

            if (isset($existingEmails[$email]) || isset($unsubscribed[strtolower($email)])) {
                $skipped++;
                continue;
            }

            MarketingContact::create([
                'email' => $email,
                'first_name' => !empty($validated['first_name_column']) ? ($row[$validated['first_name_column']] ?? null) : null,
                'company_name' => !empty($validated['company_name_column']) ? ($row[$validated['company_name_column']] ?? null) : null,
                'phone' => !empty($validated['phone_column']) ? ($row[$validated['phone_column']] ?? null) : null,
                'consent_type' => $validated['consent_type'],
                'consent_source' => $validated['consent_source'],
                'consented_at' => now(),
                'status' => 'subscribed',
                'unsubscribe_token' => Str::random(40),
            ]);

            $existingEmails[$email] = true;
            $imported++;
        }

        fclose($handle);
        Storage::disk('local')->delete($path);
        Session::forget('marketing_import_path');

        return redirect()->route('marketing.contacts.index')->with('success', "Imported {$imported} contact(s), skipped {$skipped} (duplicate/unsubscribed/invalid).");
    }
}
