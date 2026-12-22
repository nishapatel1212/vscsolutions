@extends('layouts.app')

@section('title', 'Edit Job')

@section('content_header')
<div>
    <h1 class="page-title">Edit Job</h1>
</div>
@endsection

@section('content')

@if($errors->any())
    <div class="alert-soft alert-danger mb-3">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form action="{{ route('jobs.update', $job->id) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="panel mb-4">
        <div class="panel-header">
            <h5><i class="fas fa-calendar-check me-2"></i> Job Details</h5>
        </div>

        <div class="p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title', $job->title) }}" required>
                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">Scheduled Date <span class="text-danger">*</span></label>
                    <input type="date" name="scheduled_date" class="form-control @error('scheduled_date') is-invalid @enderror"
                           value="{{ old('scheduled_date', $job->scheduled_date->format('Y-m-d')) }}" required>
                    @error('scheduled_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <label class="form-label">Start Time</label>
                    <input type="time" name="start_time" class="form-control @error('start_time') is-invalid @enderror"
                           value="{{ old('start_time', $job->start_time ? substr($job->start_time, 0, 5) : '') }}">
                    @error('start_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label">End Time</label>
                    <input type="time" name="end_time" class="form-control @error('end_time') is-invalid @enderror"
                           value="{{ old('end_time', $job->end_time ? substr($job->end_time, 0, 5) : '') }}">
                    @error('end_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <label class="form-label">Customer</label>
                    <select name="customer_id" class="form-control">
                        <option value="">-- None --</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" {{ old('customer_id', $job->customer_id) == $customer->id ? 'selected' : '' }}>
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Linked Quote</label>
                    <select name="quote_id" class="form-control">
                        <option value="">-- None --</option>
                        @foreach($quotes as $quote)
                            <option value="{{ $quote->id }}" {{ old('quote_id', $job->quote_id) == $quote->id ? 'selected' : '' }}>
                                {{ $quote->quote_number }} — {{ $quote->customer_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-md-6">
                    <label class="form-label">Technician</label>
                    <input type="text" name="technician" class="form-control" value="{{ old('technician', $job->technician) }}">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-control">
                        @foreach(['scheduled', 'in_progress', 'completed', 'cancelled'] as $status)
                            <option value="{{ $status }}" {{ old('status', $job->status) == $status ? 'selected' : '' }}>
                                {{ str_replace('_', ' ', ucfirst($status)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="3">{{ old('notes', $job->notes) }}</textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="text-center mb-5">
        <button type="submit" class="btn btn-gold btn-lg">
            <i class="fas fa-save"></i> Update Job
        </button>
        <a href="{{ route('jobs.index') }}" class="btn btn-outline-secondary btn-lg">Cancel</a>
    </div>
</form>

@if($job->exists)
<div class="panel mb-4">
    <div class="panel-header">
        <h5><i class="fas fa-user-hard-hat me-2"></i> Assigned Workers</h5>
    </div>

    <div class="p-4">
        @if(session('success'))
            <div class="alert-soft alert-success mb-3">{{ session('success') }}</div>
        @endif

        @php
            $totalHours = $job->workers->sum('pivot.hours');
            $totalCost = $job->workers->sum(fn($w) => ($w->pivot->hours ?? 0) * ($w->pivot->pay_rate ?? 0));
        @endphp

        @if($job->workers->isNotEmpty())
            <table class="table table-sm mb-3">
                <thead>
                    <tr><th>Worker</th><th>Date</th><th>Start</th><th>Hours</th><th>Pay Rate</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach($job->workers as $worker)
                        <tr>
                            <td>{{ $worker->name }} <span class="text-muted">({{ str_replace('_', ' ', $worker->role) }})</span></td>
                            <td>{{ \Carbon\Carbon::parse($worker->pivot->date)->format('d M Y') }}</td>
                            <td>{{ $worker->pivot->start_time ? substr($worker->pivot->start_time, 0, 5) : '—' }}</td>
                            <td>{{ $worker->pivot->hours ?? '—' }}</td>
                            <td>{{ $worker->pivot->pay_rate ? '$' . number_format($worker->pivot->pay_rate, 2) : '—' }}</td>
                            <td class="text-end">
                                <form action="{{ route('jobs.unassignWorker', [$job->id, $worker->id]) }}" method="POST" onsubmit="return confirm('Remove this worker from the job?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon" title="Remove"><i class="fas fa-times"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="text-muted mb-3" style="font-size:13px;">
                Total labour: <strong>{{ $totalHours }}</strong> hour(s)
                @if($totalCost > 0) — <strong>${{ number_format($totalCost, 2) }}</strong> @endif
            </p>
        @else
            <p class="text-muted">No workers assigned yet.</p>
        @endif

        <form action="{{ route('jobs.assignWorker', $job->id) }}" method="POST" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-3">
                <label class="form-label">Worker</label>
                <select name="worker_id" class="form-control" required>
                    <option value="">-- Select --</option>
                    @foreach($availableWorkers as $worker)
                        <option value="{{ $worker->id }}">{{ $worker->name }} ({{ str_replace('_', ' ', $worker->role) }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Date</label>
                <input type="date" name="date" class="form-control" value="{{ $job->scheduled_date->format('Y-m-d') }}" required>
            </div>
            <div class="col-md-2">
                <label class="form-label">Start</label>
                <input type="time" name="start_time" class="form-control">
            </div>
            <div class="col-md-1">
                <label class="form-label">Hours</label>
                <input type="number" step="0.5" min="0" name="hours" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label">Pay rate ($/hr)</label>
                <input type="number" step="0.01" min="0" name="pay_rate" class="form-control">
            </div>
            <div class="col-md-1 d-flex align-items-center">
                <div class="form-check">
                    <input type="checkbox" name="notify_sms" value="1" class="form-check-input" id="notifySms">
                    <label class="form-check-label" for="notifySms" style="font-size:12px;">SMS</label>
                </div>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-gold w-100">Assign</button>
            </div>
        </form>
        @if($availableWorkers->isEmpty())
            <p class="text-muted mt-2 mb-0" style="font-size:13px;">No active workers are marked available on this job's weekday.</p>
        @endif
    </div>
</div>
@endif

@endsection
