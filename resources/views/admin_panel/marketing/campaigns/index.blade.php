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

<div class="panel">
    <div class="panel-header d-flex justify-content-end align-items-center">
        <a href="{{ route('marketing.campaigns.create') }}" class="btn btn-sm btn-gold">+ New Campaign</a>
    </div>

    <div class="table-responsive">
        <table class="table w-100">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Template</th>
                    <th>Segment</th>
                    <th>Status</th>
                    <th>Scheduled / Sent</th>
                    <th>Sent</th>
                    <th>Opened</th>
                    <th>Clicked</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($campaigns as $campaign)
                    @php($stats = $campaign->stats())
                    <tr>
                        <td>{{ $campaign->name }}</td>
                        <td>{{ $campaign->emailTemplate->name ?? '—' }}</td>
                        <td>{{ !empty($campaign->segment_filter['tags']) ? implode(', ', $campaign->segment_filter['tags']) : 'Everyone' }}</td>
                        <td><span class="status-badge status-{{ $campaign->status }}">{{ $campaign->status }}</span></td>
                        <td>
                            @if($campaign->status === 'scheduled' && $campaign->scheduled_at)
                                {{ $campaign->scheduled_at->format('d M Y H:i') }}
                            @elseif(in_array($campaign->status, ['sending', 'sent']))
                                {{ $campaign->updated_at->format('d M Y H:i') }}
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ $stats['sent'] }}</td>
                        <td>{{ $stats['opened'] }}</td>
                        <td>{{ $stats['clicked'] }}</td>
                        <td class="text-end">
                            <a href="{{ route('marketing.campaigns.report', $campaign->id) }}" class="btn-icon" title="Report"><i class="fas fa-chart-bar"></i></a>
                            @if($campaign->status === 'draft')
                                <a href="{{ route('marketing.campaigns.edit', $campaign->id) }}" class="btn-icon" title="Edit"><i class="fas fa-edit"></i></a>
                            @endif
                            <form action="{{ route('marketing.campaigns.duplicate', $campaign->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn-icon" title="Duplicate"><i class="fas fa-copy"></i></button>
                            </form>
                            @if($campaign->status === 'draft')
                                <form action="{{ route('marketing.campaigns.destroy', $campaign->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this draft campaign?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-4">No campaigns yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
