@extends('layouts.app')

@section('title', 'Edit Campaign')

@section('content_header')
<div>
    <h1 class="page-title">{{ $campaign->name }}</h1>
    <span class="status-badge status-{{ $campaign->status }}">{{ $campaign->status }}</span>
</div>
@endsection

@section('content')

@if(session('success'))
    <div class="alert-soft alert-success mb-3">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert-soft alert-danger mb-3">{{ session('error') }}</div>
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
    <div class="col-md-7">
        <div class="panel mb-4">
            <div class="panel-header"><h5>Details</h5></div>
            <div class="p-4">
                <form action="{{ route('marketing.campaigns.update', $campaign->id) }}" method="POST">
                    @csrf @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Campaign name</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $campaign->name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email template</label>
                            <select name="email_template_id" class="form-control" required>
                                @foreach($templates as $template)
                                    <option value="{{ $template->id }}" {{ $campaign->email_template_id == $template->id ? 'selected' : '' }}>{{ $template->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Segment (leave blank for everyone subscribed)</label>
                            <div class="d-flex gap-3 flex-wrap">
                                @foreach($tags as $tag)
                                    <div class="form-check">
                                        <input type="checkbox" name="tags[]" value="{{ $tag }}" class="form-check-input" id="tag-{{ $loop->index }}"
                                               {{ in_array($tag, $campaign->segment_filter['tags'] ?? []) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="tag-{{ $loop->index }}">{{ $tag }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-gold mt-3">Save</button>
                </form>
            </div>
        </div>

        @if($campaign->emailTemplate)
            <div class="panel">
                <div class="panel-header"><h5>Preview</h5></div>
                <div class="p-4">
                    <p><strong>Subject:</strong> {{ str_replace(['{{first_name}}', '{{company_name}}'], ['Jamie', 'Acme Co'], $campaign->emailTemplate->subject) }}</p>
                    <div class="border rounded p-3" style="font-size:13px;">{!! str_replace(['{{first_name}}', '{{company_name}}'], ['Jamie', 'Acme Co'], $campaign->emailTemplate->body) !!}</div>
                </div>
            </div>
        @endif
    </div>

    <div class="col-md-5">
        <div class="panel mb-4">
            <div class="panel-header"><h5>Send</h5></div>
            <div class="p-4">
                <p class="text-muted">Matches <strong>{{ $matchingCount }}</strong> subscribed contact(s) right now.</p>

                <form action="{{ route('marketing.campaigns.sendTest', $campaign->id) }}" method="POST" class="d-flex gap-2 mb-3">
                    @csrf
                    <input type="email" name="email" class="form-control form-control-sm" placeholder="you@example.com" required>
                    <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">Send test</button>
                </form>

                @if(in_array($campaign->status, ['draft', 'paused']))
                    <form action="{{ route('marketing.campaigns.sendNow', $campaign->id) }}" method="POST" class="mb-2" onsubmit="return confirm('Send this campaign now?');">
                        @csrf
                        <button type="submit" class="btn btn-gold w-100">Send Now</button>
                    </form>

                    <form action="{{ route('marketing.campaigns.schedule', $campaign->id) }}" method="POST" class="d-flex gap-2">
                        @csrf
                        <input type="datetime-local" name="scheduled_at" class="form-control form-control-sm" required>
                        <button type="submit" class="btn btn-sm btn-outline-secondary text-nowrap">Schedule</button>
                    </form>
                @elseif($campaign->status === 'sending')
                    <form action="{{ route('marketing.campaigns.pause', $campaign->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger w-100">Pause</button>
                    </form>
                @elseif($campaign->status === 'scheduled')
                    <p class="text-muted">Scheduled for {{ $campaign->scheduled_at->format('d M Y H:i') }}.</p>
                    <form action="{{ route('marketing.campaigns.pause', $campaign->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger w-100">Cancel schedule</button>
                    </form>
                @elseif($campaign->status === 'sent')
                    <p class="text-success mb-0"><i class="fas fa-check-circle"></i> Fully sent.</p>
                @endif

                <a href="{{ route('marketing.campaigns.report', $campaign->id) }}" class="btn btn-outline-secondary w-100 mt-3">View Report</a>
            </div>
        </div>
    </div>
</div>

@endsection
