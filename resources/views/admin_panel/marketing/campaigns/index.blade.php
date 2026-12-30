@extends('layouts.app')

@section('title', 'Marketing Campaigns')

@section('content_header')
<div class="mb-4">
    <h1 class="page-title page-title-sm">Marketing Campaigns</h1>
    <p class="page-subtitle">Send bulk emails via Brevo to your subscribed contacts</p>
</div>
@endsection

@section('content')

@if(session('success'))
    <div class="alert-soft alert-success mb-3">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert-soft alert-danger mb-3">{{ session('error') }}</div>
@endif

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="{{ route('marketing.contacts.index') }}" class="btn btn-outline-secondary btn-sm">Contacts</a>
    <a href="{{ route('marketing.campaigns.create') }}" class="btn btn-gold btn-sm">+ New Campaign</a>
</div>

<div class="panel">
    <div class="table-responsive">
        <table class="table w-100">
            <thead>
                <tr><th>Name</th><th>Template</th><th>Status</th><th>Scheduled</th><th class="text-end">Action</th></tr>
            </thead>
            <tbody>
                @forelse($campaigns as $campaign)
                    <tr>
                        <td>{{ $campaign->name }}</td>
                        <td>{{ $campaign->emailTemplate->name ?? '—' }}</td>
                        <td><span class="status-badge status-{{ $campaign->status }}">{{ $campaign->status }}</span></td>
                        <td>{{ optional($campaign->scheduled_at)->format('d M Y H:i') ?? '—' }}</td>
                        <td class="text-end">
                            <a href="{{ route('marketing.campaigns.edit', $campaign->id) }}" class="btn-icon" title="Edit"><i class="fas fa-edit"></i></a>
                            <a href="{{ route('marketing.campaigns.report', $campaign->id) }}" class="btn-icon" title="Report"><i class="fas fa-chart-bar"></i></a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No campaigns yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
