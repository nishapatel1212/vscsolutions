@extends('layouts.portal')

@section('title', 'My Jobs')

@php
    $tab = request('tab', 'upcoming');
@endphp

@section('content')

<div class="portal-page-header">
    <h1 class="portal-page-title">My Jobs</h1>
    <p class="portal-page-subtitle">Upcoming and past jobs with {{ company('company_name') }}.</p>
</div>

<div class="portal-filter-tabs">
    <a href="{{ route('portal.jobs.index') }}" class="portal-filter-tab {{ $tab === 'upcoming' ? 'active' : '' }}">Upcoming</a>
    <a href="{{ route('portal.jobs.index', ['tab' => 'past']) }}" class="portal-filter-tab {{ $tab === 'past' ? 'active' : '' }}">Past</a>
</div>

@php $jobs = $tab === 'past' ? $past : $upcoming; @endphp

@if ($jobs->isEmpty())
    <div class="portal-card">
        @include('portal.partials.empty-state', [
            'icon' => 'fa-calendar-check',
            'message' => $tab === 'past' ? 'No past jobs yet.' : 'No upcoming jobs scheduled.',
            'actionLabel' => 'Call us to book a job',
            'actionIcon' => 'fa-phone',
            'actionHref' => $tab !== 'past' && company('phone') ? 'tel:' . company('phone') : null,
        ])
    </div>
@else
    @foreach ($jobs as $job)
        <div class="portal-item-card">
            <div>
                <div class="title">{{ $job->title }}</div>
                <div class="meta">
                    <span><i class="fas fa-calendar-day"></i>{{ optional($job->scheduled_date)->format('D j M Y') }}</span>
                    @if ($job->start_time)
                        <span><i class="fas fa-clock"></i>{{ \Carbon\Carbon::parse($job->start_time)->format('g:ia') }}</span>
                    @endif
                    @if ($job->technician)
                        <span><i class="fas fa-user-gear"></i>{{ $job->technician }}</span>
                    @endif
                </div>
                @if ($job->notes)
                    <div class="meta mt-1"><span><i class="fas fa-note-sticky"></i>{{ $job->notes }}</span></div>
                @endif
            </div>
            @include('portal.partials.status-badge', ['status' => $job->status])
        </div>
    @endforeach
@endif

@endsection
