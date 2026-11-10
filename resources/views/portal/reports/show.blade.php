@extends('layouts.portal')

@section('title', 'Safety Check Report')

@section('content')

<div class="portal-page-header">
    <div class="portal-breadcrumb"><a href="{{ route('portal.reports.index') }}">Safety Check Reports</a> / {{ $data->address }}</div>
    <h1 class="portal-page-title">Safety Check Report</h1>
    <p class="portal-page-subtitle">{{ $data->address }} &middot; {{ optional($data->report_date)->format('D j M Y') }}</p>
</div>

<div class="portal-card mb-3">
    <div class="portal-card-header">
        <h2><i class="fas fa-shield-halved"></i>Result</h2>
        @include('portal.partials.status-badge', ['status' => $data->safety_check_status])
    </div>
</div>

<a href="{{ route('portal.reports.pdf', $data) }}" class="btn btn-portal-outline" data-portal-link-loading data-loading-text="Preparing PDF…">
    <i class="fas fa-download me-1"></i>Download PDF
</a>

@endsection
