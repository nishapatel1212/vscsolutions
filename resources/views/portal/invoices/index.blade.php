@extends('layouts.portal')

@section('title', 'My Invoices')

@php
    $filter = request('status', 'all');
    $filtered = $invoices->filter(function ($invoice) use ($filter) {
        return $filter === 'all' || $invoice->payment_status === $filter;
    });
    $tabs = [
        'all' => 'All',
        'unpaid' => 'Unpaid',
        'overdue' => 'Overdue',
        'paid' => 'Paid',
    ];
@endphp

@section('content')

<div class="portal-page-header">
    <h1 class="portal-page-title">My Invoices</h1>
    <p class="portal-page-subtitle">View and pay invoices from {{ company('company_name') }}.</p>
</div>

<div class="portal-filter-tabs">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('portal.invoices.index', $key === 'all' ? [] : ['status' => $key]) }}"
           class="portal-filter-tab {{ $filter === $key ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="portal-card">
    @if ($filtered->isEmpty())
        @include('portal.partials.empty-state', [
            'icon' => 'fa-file-invoice-dollar',
            'message' => $invoices->isEmpty() ? 'No invoices yet.' : 'No invoices match this filter.',
        ])
    @else
        <table class="portal-table">
            <thead>
                <tr>
                    <th>Invoice No.</th>
                    <th>Due Date</th>
                    <th>Total</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($filtered as $invoice)
                    <tr>
                        <td data-label="Invoice No.">{{ $invoice->quote_number }}</td>
                        <td data-label="Due Date" class="{{ $invoice->payment_status === 'overdue' ? 'portal-text-overdue' : '' }}">
                            {{ optional($invoice->due_date)->format('j M Y') }}
                        </td>
                        <td data-label="Total">${{ number_format($invoice->total, 2) }}</td>
                        <td data-label="Balance">${{ number_format($invoice->balance_remaining, 2) }}</td>
                        <td data-label="Status">@include('portal.partials.status-badge', ['status' => $invoice->payment_status])</td>
                        <td class="portal-card-row-action">
                            <a href="{{ route('portal.invoices.show', $invoice) }}" class="btn btn-portal-outline btn-sm">View</a>
                            @if ($invoice->balance_remaining > 0)
                                <a href="{{ route('portal.invoices.pay', $invoice) }}" class="btn btn-portal-primary btn-sm" data-portal-link-loading>Pay</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>

@endsection
