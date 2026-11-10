@extends('layouts.portal')

@section('title', 'Dashboard')

@php
    $firstName = auth('customer')->user()->name ? explode(' ', auth('customer')->user()->name)[0] : null;
    $nextJob = $upcomingJobs->first();
    $needsAttention = $openQuotes->count() + $unpaidInvoices->count();
@endphp

@section('content')

<div class="portal-page-header">
    <h1 class="portal-page-title">Welcome back{{ $firstName ? ', ' . $firstName : '' }}</h1>
    <p class="portal-page-subtitle">Here's what's happening with your account.</p>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-4">
        <div class="portal-stat-card">
            <div class="icon"><i class="fas fa-calendar-check"></i></div>
            <div>
                <div class="value">{{ $upcomingJobs->count() }}</div>
                <div class="label">Upcoming Jobs</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="portal-stat-card">
            <div class="icon"><i class="fas fa-file-lines"></i></div>
            <div>
                <div class="value">{{ $openQuotes->count() }}</div>
                <div class="label">Open Quotes</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4">
        <div class="portal-stat-card">
            <div class="icon"><i class="fas fa-dollar-sign"></i></div>
            <div>
                <div class="value">${{ number_format($unpaidInvoices->sum('balance_remaining'), 2) }}</div>
                <div class="label">Amount Owing</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        @if ($nextJob)
            <div class="portal-highlight-card mb-3">
                <div class="eyebrow">Next Job</div>
                <h3>{{ $nextJob->title }}</h3>
                <div class="meta">
                    <span><i class="fas fa-calendar-day"></i>{{ optional($nextJob->scheduled_date)->format('D j M Y') }}</span>
                    @if ($nextJob->start_time)
                        <span><i class="fas fa-clock"></i>{{ \Carbon\Carbon::parse($nextJob->start_time)->format('g:ia') }}</span>
                    @endif
                    @if ($nextJob->technician)
                        <span><i class="fas fa-user-gear"></i>{{ $nextJob->technician }}</span>
                    @endif
                </div>
            </div>
        @endif

        <div class="portal-card mb-3">
            <div class="portal-card-header">
                <h2><i class="fas fa-bell"></i>Needs Your Attention</h2>
            </div>

            @if ($needsAttention === 0)
                @include('portal.partials.empty-state', [
                    'icon' => 'fa-circle-check',
                    'message' => "You're all caught up — nothing needs your attention right now.",
                ])
            @else
                @foreach ($openQuotes as $quote)
                    <div class="portal-item-card">
                        <div>
                            <div class="title">Quote {{ $quote->quote_number }} is awaiting your response</div>
                            <div class="meta"><span>${{ number_format($quote->total, 2) }}</span></div>
                        </div>
                        <a href="{{ route('portal.quotes.show', $quote) }}" class="btn btn-portal-outline btn-sm">Review</a>
                    </div>
                @endforeach

                @foreach ($unpaidInvoices as $invoice)
                    <div class="portal-item-card">
                        <div>
                            <div class="title">Invoice {{ $invoice->quote_number }} — ${{ number_format($invoice->balance_remaining, 2) }} owing</div>
                            <div class="meta">
                                <span class="{{ $invoice->payment_status === 'overdue' ? 'portal-text-overdue' : '' }}">
                                    Due {{ optional($invoice->due_date)->format('D j M Y') }}
                                </span>
                            </div>
                        </div>
                        <a href="{{ route('portal.invoices.pay', $invoice) }}" class="btn btn-portal-primary btn-sm" data-portal-link-loading>Pay</a>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    <div class="col-lg-4">
        <div class="portal-contact-card">
            <h2 class="h6 mb-3" style="color: var(--latin-navy-deep); font-weight: 700;">Need help?</h2>
            @if (company('phone'))
                <a href="tel:{{ company('phone') }}" class="contact-row text-decoration-none">
                    <i class="fas fa-phone"></i>
                    <span>{{ company('phone') }}</span>
                </a>
            @endif
            @if (company('email'))
                <a href="mailto:{{ company('email') }}" class="contact-row text-decoration-none">
                    <i class="fas fa-envelope"></i>
                    <span>{{ company('email') }}</span>
                </a>
            @endif
        </div>
    </div>
</div>

@endsection
