@extends('layouts.app')

@section('title', 'Worker — ' . $worker->name)

@section('content_header')
<div class="mb-4">
    <h1 class="page-title page-title-sm">{{ $worker->name }}</h1>
    <p class="page-subtitle">
        {{ str_replace('_', ' ', ucfirst($worker->role)) }}
        <span class="status-badge status-{{ $worker->status }}">{{ $worker->status }}</span>
    </p>
</div>
@endsection

@section('content')

@if(session('success'))
    <div class="alert-soft alert-success mb-3">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert-soft alert-danger mb-3">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4">
    <div class="col-md-8">
        <form action="{{ route('workers.update', $worker->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="panel mb-4">
                <div class="panel-header"><h5>Details</h5></div>
                <div class="p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $worker->name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-control">
                                @foreach(['electrician', 'apprentice', 'trade_assistant'] as $role)
                                    <option value="{{ $role }}" {{ old('role', $worker->role) == $role ? 'selected' : '' }}>{{ str_replace('_', ' ', ucfirst($role)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $worker->phone) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $worker->email) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Suburb</label>
                            <input type="text" name="suburb" class="form-control" value="{{ old('suburb', $worker->suburb) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Employment type</label>
                            <select name="employment_type" class="form-control">
                                @foreach(['casual', 'abn', 'either'] as $type)
                                    <option value="{{ $type }}" {{ old('employment_type', $worker->employment_type) == $type ? 'selected' : '' }}>{{ strtoupper($type) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ABN</label>
                            <input type="text" name="abn" class="form-control" value="{{ old('abn', $worker->abn) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Experience (years)</label>
                            <input type="number" min="0" name="experience_years" class="form-control" value="{{ old('experience_years', $worker->experience_years) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Licence No.</label>
                            <input type="text" name="licence_no" class="form-control" value="{{ old('licence_no', $worker->licence_no) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Licence Expiry</label>
                            <input type="date" name="licence_expiry" class="form-control" value="{{ old('licence_expiry', optional($worker->licence_expiry)->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mt-4">
                                <input type="checkbox" name="white_card" value="1" class="form-check-input" id="whiteCard" {{ old('white_card', $worker->white_card) ? 'checked' : '' }}>
                                <label class="form-check-label" for="whiteCard">Has White Card</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">White Card No.</label>
                            <input type="text" name="white_card_no" class="form-control" value="{{ old('white_card_no', $worker->white_card_no) }}">
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mt-4">
                                <input type="checkbox" name="own_transport" value="1" class="form-check-input" id="ownTransport" {{ old('own_transport', $worker->own_transport) ? 'checked' : '' }}>
                                <label class="form-check-label" for="ownTransport">Has Own Transport</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-control">
                                @foreach(['applicant', 'active', 'inactive', 'rejected'] as $status)
                                    <option value="{{ $status }}" {{ old('status', $worker->status) == $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Days available</label>
                            <div class="d-flex gap-3 flex-wrap">
                                @foreach(['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'] as $val => $label)
                                    <div class="form-check">
                                        <input type="checkbox" name="days_available[]" value="{{ $val }}" class="form-check-input" id="day-{{ $val }}"
                                               {{ in_array($val, old('days_available', $worker->days_available ?? [])) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="day-{{ $val }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="4">{{ old('notes', $worker->notes) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-gold"><i class="fas fa-save"></i> Save</button>
        </form>
    </div>

    <div class="col-md-4">
        <div class="panel mb-4">
            <div class="panel-header"><h5>Actions</h5></div>
            <div class="p-4 d-flex flex-column gap-2">
                @if($worker->cv_path)
                    <a href="{{ route('workers.downloadCv', $worker->id) }}" class="btn btn-outline-secondary"><i class="fas fa-file-download"></i> Download CV</a>
                @else
                    <p class="text-muted mb-0">No CV on file.</p>
                @endif

                @if($worker->status === 'applicant')
                    <form action="{{ route('workers.approve', $worker->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-success w-100"><i class="fas fa-check"></i> Approve (make active)</button>
                    </form>
                    <form action="{{ route('workers.reject', $worker->id) }}" method="POST" onsubmit="return confirm('Reject this applicant?');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger w-100"><i class="fas fa-times"></i> Reject</button>
                    </form>
                @endif

                <form action="{{ route('workers.destroy', $worker->id) }}" method="POST" onsubmit="return confirm('Delete this worker permanently?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger w-100"><i class="fas fa-trash"></i> Delete</button>
                </form>
            </div>
        </div>

        <div class="panel">
            <div class="panel-header"><h5>Job History</h5></div>
            <div class="p-4">
                @forelse($worker->jobs as $job)
                    <p class="mb-2">
                        <a href="{{ route('jobs.edit', $job->id) }}">{{ $job->title }}</a>
                        — {{ \Carbon\Carbon::parse($job->pivot->date)->format('d M Y') }}
                    </p>
                @empty
                    <p class="text-muted mb-0">No jobs assigned yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@endsection
