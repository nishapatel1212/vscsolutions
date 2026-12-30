@extends('layouts.app')

@section('title', 'Campaign Report')

@section('content_header')
<div>
    <h1 class="page-title">{{ $campaign->name }} — Report</h1>
</div>
@endsection

@section('content')

<div class="row g-3 mb-4">
    @foreach(['total' => 'Total', 'sent' => 'Sent', 'opened' => 'Opened', 'clicked' => 'Clicked', 'bounced' => 'Bounced', 'unsubscribed' => 'Unsubscribed'] as $key => $label)
        <div class="col-md-2 col-6">
            <div class="panel text-center p-3">
                <div class="fs-3 fw-bold">{{ $stats[$key] }}</div>
                <div class="text-muted" style="font-size:12px;">{{ $label }}</div>
            </div>
        </div>
    @endforeach
</div>

<a href="{{ route('marketing.campaigns.edit', $campaign->id) }}" class="btn btn-outline-secondary btn-sm">&larr; Back to campaign</a>

@endsection
