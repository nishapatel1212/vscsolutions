@extends('layouts.portal')

@section('title', 'Safety Check Reports')

@section('content')

<div class="portal-page-header">
    <h1 class="portal-page-title">Safety Check Reports</h1>
    <p class="portal-page-subtitle">Electrical safety inspection reports for your property.</p>
</div>

@if ($reports->isEmpty())
    <div class="portal-card">
        @include('portal.partials.empty-state', [
            'icon' => 'fa-shield-halved',
            'message' => 'No safety check reports yet.',
            'actionLabel' => 'Book a safety check',
            'actionIcon' => 'fa-phone',
            'actionHref' => company('phone') ? 'tel:' . company('phone') : null,
        ])
    </div>
@else
    @foreach ($reports as $report)
        <div class="portal-item-card">
            <div>
                <div class="title">{{ $report->address }}</div>
                <div class="meta">
                    <span><i class="fas fa-calendar-day"></i>{{ optional($report->report_date)->format('D j M Y') }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                @include('portal.partials.status-badge', ['status' => $report->safety_check_status])
                <a href="{{ route('portal.reports.show', $report) }}" class="btn btn-portal-outline btn-sm">View</a>
            </div>
        </div>
    @endforeach
@endif

@endsection
