@if($errors->any())
    <div class="alert-soft alert-danger mb-3">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ $action }}" method="POST">
    @csrf
    @if($method !== 'POST') @method($method) @endif

    <div class="panel mb-4">
        <div class="p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" value="{{ old('email', $contact->email ?? '') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">First Name</label>
                    <input type="text" name="first_name" class="form-control" value="{{ old('first_name', $contact->first_name ?? '') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Company Name</label>
                    <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $contact->company_name ?? '') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control" value="{{ old('phone', $contact->phone ?? '') }}">
                </div>
                <div class="col-md-12">
                    <label class="form-label">Tags (comma-separated)</label>
                    <input type="text" name="tags" class="form-control" value="{{ old('tags', $contact ? implode(', ', $contact->tags ?? []) : '') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Consent type <span class="text-danger">*</span></label>
                    <select name="consent_type" class="form-control" required>
                        @foreach(['express' => 'Express (opted in directly)', 'inferred_relationship' => 'Inferred — existing relationship', 'inferred_published' => 'Inferred — publicly published contact'] as $val => $label)
                            <option value="{{ $val }}" {{ old('consent_type', $contact->consent_type ?? '') == $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Consent source <span class="text-danger">*</span></label>
                    <input type="text" name="consent_source" class="form-control" value="{{ old('consent_source', $contact->consent_source ?? '') }}" placeholder="e.g. Business card at trade show" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Consent note</label>
                    <input type="text" name="consent_note" class="form-control" value="{{ old('consent_note', $contact->consent_note ?? '') }}">
                </div>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> Save</button>
    <a href="{{ route('marketing.contacts.index') }}" class="btn btn-outline-secondary">Cancel</a>
</form>
