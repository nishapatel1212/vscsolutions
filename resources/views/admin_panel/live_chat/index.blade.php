@extends('layouts.app')

@section('title', 'Live Chat')

@section('content_header')
<div>
    <h1 class="page-title page-title-sm">Live Chat</h1>
</div>
@endsection

@section('content')

@if(session('success'))
    <div class="alert-soft alert-success mb-3">
        <i class="fas fa-check-circle"></i>
        {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert-soft alert-danger mb-3">
        <i class="fas fa-exclamation-circle"></i>
        {{ session('error') }}
    </div>
@endif

<div class="live-chat-layout" id="liveChatApp"
     data-base-url="{{ url('live-chat') }}"
     data-messages-url-template="{{ url('live-chat/__ID__/messages') }}"
     data-reply-url-template="{{ url('live-chat/__ID__/reply') }}"
     data-selected-id="{{ $selected->id ?? '' }}"
     data-current-user-id="{{ auth()->id() }}">

    <div class="live-chat-list panel">
        <div class="live-chat-list-tabs">
            @foreach(['open' => 'Open', 'waiting' => 'Waiting', 'closed' => 'Closed', 'all' => 'All'] as $value => $label)
                <a href="{{ route('live-chat.index', ['status' => $value]) }}"
                   class="live-chat-tab {{ $statusFilter === $value ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="live-chat-conversations">
            @forelse($conversations as $conversation)
                <a href="{{ route('live-chat.index', ['status' => $statusFilter, 'id' => $conversation->id]) }}"
                   class="live-chat-conversation-row {{ $selected && $selected->id === $conversation->id ? 'active' : '' }}">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong>{{ $conversation->name ?: 'Website visitor' }}</strong>
                        @if($conversation->unread_count > 0)
                            <span class="sidebar-badge">{{ $conversation->unread_count }}</span>
                        @endif
                    </div>
                    <div class="live-chat-preview text-muted">
                        @if($conversation->lead_id)
                            <i class="fas fa-user-check text-success" title="Linked to a lead"></i>
                        @endif
                        {{ $conversation->phone ?? $conversation->email ?? 'No contact info' }}
                    </div>
                    <div class="live-chat-time text-muted">
                        {{ optional($conversation->last_message_at)->diffForHumans() }}
                        @if($conversation->assignedUser)
                            &middot; {{ $conversation->assignedUser->name }}
                        @endif
                    </div>
                </a>
            @empty
                <p class="text-muted text-center p-4">No conversations here.</p>
            @endforelse
        </div>
    </div>

    <div class="live-chat-thread panel">
        @if($selected)
            <div class="live-chat-thread-header">
                <div>
                    <strong>{{ $selected->name ?: 'Website visitor' }}</strong>
                    <span class="status-badge status-{{ $selected->status === 'open' ? 'sent' : ($selected->status === 'waiting' ? 'draft' : 'declined') }}">{{ ucfirst($selected->status) }}</span>
                    <div class="text-muted" style="font-size:13px;">
                        {{ $selected->phone }} {{ $selected->email ? '· ' . $selected->email : '' }}
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <form action="{{ route('live-chat.assign', $selected->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-user"></i> Assign to me
                        </button>
                    </form>

                    @if($selected->status === 'closed')
                        <form action="{{ route('live-chat.reopen', $selected->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Reopen</button>
                        </form>
                    @else
                        <form action="{{ route('live-chat.close', $selected->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Close</button>
                        </form>
                    @endif

                    @if($selected->lead_id)
                        <a href="{{ route('leads.show', $selected->lead_id) }}" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-user-check"></i> View Lead
                        </a>
                    @else
                        <form action="{{ route('live-chat.convert-to-lead', $selected->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Convert to Lead</button>
                        </form>
                    @endif

                    <form action="{{ route('live-chat.link-customer', $selected->id) }}" method="POST" class="d-flex gap-1">
                        @csrf
                        <select name="customer_id" class="form-control form-control-sm" style="width:160px;">
                            <option value="">Link customer&hellip;</option>
                            @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" {{ $selected->customer_id == $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn btn-outline-secondary btn-sm">Link</button>
                    </form>
                </div>
            </div>

            <div class="live-chat-messages" id="liveChatMessages"></div>

            <form id="liveChatReplyForm" class="live-chat-reply-form">
                @csrf
                <textarea name="body" class="form-control" rows="2" placeholder="Type a reply..." required></textarea>
                <button type="submit" class="btn btn-gold">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        @else
            <div class="live-chat-empty text-muted">
                <i class="fas fa-comments fa-2x mb-2"></i>
                <p>Select a conversation to view it.</p>
            </div>
        @endif
    </div>
</div>

@endsection

@push('scripts')
<script src="{{ asset('js/pages/live-chat.js') }}"></script>
@endpush
