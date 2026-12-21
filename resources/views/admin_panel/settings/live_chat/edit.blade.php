@extends('layouts.app')

@section('title', 'Live Chat Settings')

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div>
        <h1 class="page-title">Live Chat</h1>
        <p class="page-subtitle">Controls the embeddable widget's hours, greeting, and staff handover/alerts</p>
    </div>
    <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left"></i> Settings
    </a>
</div>
@endsection

@section('content')

@if(session('success'))
    <div class="alert-soft alert-success mb-3">
        <i class="fas fa-check-circle"></i>
        {{ session('success') }}
    </div>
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

<form action="{{ route('settings.live-chat.update') }}" method="POST">
    @csrf
    @method('PUT')

    <div class="panel mb-4">
        <div class="panel-header">
            <h5><i class="fas fa-comments me-2"></i> General</h5>
        </div>

        <div class="p-4">
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" name="chat_enabled" id="chat_enabled" value="1" {{ old('chat_enabled', $company->chat_enabled ?? true) ? 'checked' : '' }}>
                <label class="form-check-label" for="chat_enabled">Live chat enabled</label>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Greeting</label>
                    <input type="text" name="chat_greeting" class="form-control" value="{{ old('chat_greeting', $company->chat_greeting) }}" placeholder="Hi! How can we help?">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Offline message</label>
                    <input type="text" name="chat_offline_message" class="form-control" value="{{ old('chat_offline_message', $company->chat_offline_message) }}" placeholder="We're offline right now — leave a message and we'll call you back.">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Handover to a lead after (minutes without a staff reply)</label>
                    <input type="number" min="1" max="120" name="chat_handover_minutes" class="form-control" value="{{ old('chat_handover_minutes', $company->chat_handover_minutes ?? 3) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Alert staff of a new chat via</label>
                    <select name="chat_alert_channel" class="form-control">
                        <option value="email" {{ old('chat_alert_channel', $company->chat_alert_channel ?? 'email') == 'email' ? 'selected' : '' }}>Email</option>
                        <option value="sms" {{ old('chat_alert_channel', $company->chat_alert_channel) == 'sms' ? 'selected' : '' }}>SMS</option>
                        <option value="both" {{ old('chat_alert_channel', $company->chat_alert_channel) == 'both' ? 'selected' : '' }}>Both</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Start a new chat after (hours of inactivity)</label>
                    <input type="number" min="1" max="720" name="chat_session_hours" class="form-control" value="{{ old('chat_session_hours', $company->chat_session_hours ?? 24) }}" required>
                    <div class="form-text">A returning visitor with no new messages for this long gets a fresh chat on their next visit instead of the old thread reloading. The old conversation stays in the CRM either way.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="panel mb-4">
        <div class="panel-header">
            <h5><i class="fas fa-clock me-2"></i> Chat Hours</h5>
        </div>

        <div class="p-4">
            <p class="text-muted" style="font-size:13px;">Leave every day off to treat chat as always online. Times are in {{ \App\Services\Chat\ChatService::TIMEZONE }}.</p>

            @php $labels = ['mon'=>'Monday','tue'=>'Tuesday','wed'=>'Wednesday','thu'=>'Thursday','fri'=>'Friday','sat'=>'Saturday','sun'=>'Sunday']; @endphp

            @foreach($weekdays as $day)
                @php $dayHours = old("hours.$day") ?? ($company->chat_hours[$day] ?? null); @endphp
                <div class="row g-3 align-items-center mb-2">
                    <div class="col-md-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="hours[{{ $day }}][enabled]" value="1" {{ $dayHours ? 'checked' : '' }}>
                            <label class="form-check-label">{{ $labels[$day] }}</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <input type="time" name="hours[{{ $day }}][open]" class="form-control" value="{{ $dayHours['open'] ?? '08:00' }}">
                    </div>
                    <div class="col-md-1 text-center">to</div>
                    <div class="col-md-3">
                        <input type="time" name="hours[{{ $day }}][close]" class="form-control" value="{{ $dayHours['close'] ?? '17:00' }}">
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="text-center mb-5">
        <button type="submit" class="btn btn-gold btn-lg">
            <i class="fas fa-save"></i> Save
        </button>
    </div>
</form>

@endsection
