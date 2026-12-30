@extends('layouts.app')

@section('title', 'Marketing Contacts')

@section('content_header')
<div class="mb-4">
    <h1 class="page-title page-title-sm">Marketing Contacts</h1>
    <p class="page-subtitle">Email list for marketing campaigns</p>
</div>
@endsection

@section('content')

@if(session('success'))
    <div class="alert-soft alert-success mb-3">{{ session('success') }}</div>
@endif

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <a href="{{ route('marketing.campaigns.index') }}" class="btn btn-outline-secondary btn-sm">Campaigns</a>
    </div>
    <div class="d-flex gap-2">
        <form action="{{ route('marketing.contacts.importFromCrm') }}" method="POST">
            @csrf
            <div class="input-group input-group-sm">
                <select name="from" class="form-control">
                    <option value="customers">Customers</option>
                    <option value="leads">Leads</option>
                </select>
                <button type="submit" class="btn btn-outline-secondary">Import from CRM</button>
            </div>
        </form>
        <a href="{{ route('marketing.contacts.importCsvForm') }}" class="btn btn-outline-secondary btn-sm">Import CSV</a>
        <a href="{{ route('marketing.contacts.create') }}" class="btn btn-gold btn-sm">+ Add Contact</a>
    </div>
</div>

<div class="panel">
    <div class="panel-header">
        <form method="GET" class="d-flex gap-2 flex-wrap">
            <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach(['subscribed', 'pending', 'unsubscribed', 'bounced', 'complained'] as $status)
                    <option value="{{ $status }}" {{ request('status') == $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search" value="{{ request('search') }}">
            <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table w-100">
            <thead>
                <tr><th>Email</th><th>Name</th><th>Status</th><th>Consent</th><th>Tags</th><th class="text-end">Action</th></tr>
            </thead>
            <tbody>
                @forelse($contacts as $contact)
                    <tr>
                        <td>{{ $contact->email }}</td>
                        <td>{{ $contact->first_name }}</td>
                        <td><span class="status-badge status-{{ $contact->status }}">{{ $contact->status }}</span></td>
                        <td style="font-size:12px;">{{ str_replace('_', ' ', $contact->consent_type) }}</td>
                        <td>{{ implode(', ', $contact->tags ?? []) }}</td>
                        <td class="text-end">
                            <a href="{{ route('marketing.contacts.edit', $contact->id) }}" class="btn-icon"><i class="fas fa-edit"></i></a>
                            <form action="{{ route('marketing.contacts.destroy', $contact->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this contact?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-icon"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No contacts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $contacts->links() }}</div>
</div>

@endsection
