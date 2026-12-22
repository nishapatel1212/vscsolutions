@extends('layouts.app')

@section('title', 'Workers')

@section('content_header')
<div class="mb-4">
    <h1 class="page-title page-title-sm">Workers</h1>
    <p class="page-subtitle">Casual electricians, apprentices &amp; trade assistants</p>
</div>
@endsection

@section('content')

@if(session('success'))
    <div class="alert-soft alert-success mb-3">
        <i class="fas fa-check-circle"></i>
        {{ session('success') }}
    </div>
@endif

@if($expiringSoonCount > 0)
    <div class="alert-soft alert-danger mb-3">
        <i class="fas fa-exclamation-triangle"></i>
        {{ $expiringSoonCount }} active worker(s) have a licence expiring within 30 days.
    </div>
@endif

<div class="panel">
    <div class="panel-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="btn-group">
            <a href="{{ route('workers.index', ['tab' => 'applicant']) }}" class="btn btn-sm {{ $tab == 'applicant' ? 'btn-gold' : 'btn-outline-secondary' }}">Applicants</a>
            <a href="{{ route('workers.index', ['tab' => 'active']) }}" class="btn btn-sm {{ $tab == 'active' ? 'btn-gold' : 'btn-outline-secondary' }}">Active</a>
            <a href="{{ route('workers.index', ['tab' => 'inactive']) }}" class="btn btn-sm {{ $tab == 'inactive' ? 'btn-gold' : 'btn-outline-secondary' }}">Inactive</a>
        </div>

        <form method="GET" class="d-flex gap-2 flex-wrap">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <select name="role" class="form-control form-control-sm" onchange="this.form.submit()">
                <option value="">All roles</option>
                @foreach(['electrician', 'apprentice', 'trade_assistant'] as $role)
                    <option value="{{ $role }}" {{ request('role') == $role ? 'selected' : '' }}>{{ str_replace('_', ' ', ucfirst($role)) }}</option>
                @endforeach
            </select>
            <select name="day" class="form-control form-control-sm" onchange="this.form.submit()">
                <option value="">Any day</option>
                @foreach(['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'] as $val => $label)
                    <option value="{{ $val }}" {{ request('day') == $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search name/phone/email" value="{{ request('search') }}">
            <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table w-100">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Role</th>
                    <th>Contact</th>
                    <th>Suburb</th>
                    <th>Licence</th>
                    <th>Source</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($workers as $worker)
                    <tr>
                        <td>{{ $worker->name }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($worker->role)) }}</td>
                        <td>{{ $worker->phone ?? $worker->email ?? '—' }}</td>
                        <td>{{ $worker->suburb ?? '—' }}</td>
                        <td>
                            @if($worker->licence_expiry)
                                {{ $worker->licence_expiry->format('d M Y') }}
                                @if($worker->licence_expiry->lte(now()->addDays(30)))
                                    <span class="status-badge status-overdue">expiring</span>
                                @endif
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ ucfirst(str_replace('_', ' ', $worker->source)) }}</td>
                        <td class="text-end">
                            <a href="{{ route('workers.show', $worker->id) }}" class="btn-icon" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No workers here yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
