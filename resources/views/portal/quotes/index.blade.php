@extends('layouts.portal')

@section('title', 'My Quotes')

@php
    $filter = request('status', 'all');
    $filtered = $quotes->filter(function ($quote) use ($filter) {
        return $filter === 'all' || $quote->display_status === $filter;
    });
    $tabs = [
        'all' => 'All',
        'sent' => 'Awaiting Response',
        'accepted' => 'Accepted',
        'declined' => 'Declined',
        'expired' => 'Expired',
    ];
@endphp

@section('content')

<div class="portal-page-header">
    <h1 class="portal-page-title">My Quotes</h1>
    <p class="portal-page-subtitle">Review, accept or decline quotes from {{ company('company_name') }}.</p>
</div>

<div class="portal-filter-tabs">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('portal.quotes.index', $key === 'all' ? [] : ['status' => $key]) }}"
           class="portal-filter-tab {{ $filter === $key ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="portal-card">
    @if ($filtered->isEmpty())
        @include('portal.partials.empty-state', [
            'icon' => 'fa-file-lines',
            'message' => $quotes->isEmpty() ? 'No quotes yet — contact us for a quote.' : 'No quotes match this filter.',
            'actionLabel' => 'Call us for a quote',
            'actionIcon' => 'fa-phone',
            'actionHref' => $quotes->isEmpty() && company('phone') ? 'tel:' . company('phone') : null,
        ])
    @else
        <table class="portal-table">
            <thead>
                <tr>
                    <th>Quote No.</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($filtered as $quote)
                    <tr>
                        <td data-label="Quote No.">{{ $quote->quote_number }}</td>
                        <td data-label="Date">{{ optional($quote->quote_date)->format('j M Y') }}</td>
                        <td data-label="Total">${{ number_format($quote->total, 2) }}</td>
                        <td data-label="Status">@include('portal.partials.status-badge', ['status' => $quote->display_status])</td>
                        <td class="portal-card-row-action">
                            <a href="{{ route('portal.quotes.show', $quote) }}" class="btn btn-portal-outline btn-sm">View</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

@endsection
