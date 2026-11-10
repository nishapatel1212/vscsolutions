@extends('layouts.portal')

@section('title', 'Invoice ' . $invoice->quote_number)

@section('content')

<div class="portal-page-header">
    <div class="portal-breadcrumb"><a href="{{ route('portal.invoices.index') }}">My Invoices</a> / {{ $invoice->quote_number }}</div>
    <div class="d-flex align-items-center flex-wrap gap-2">
        <h1 class="portal-page-title mb-0">Invoice {{ $invoice->quote_number }}</h1>
        @include('portal.partials.status-badge', ['status' => $invoice->payment_status])
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="portal-card mb-3">
            <div class="text-muted mb-3" style="font-size: 13.5px;">
                Due {{ optional($invoice->due_date)->format('D j M Y') }}
            </div>

            <div class="table-responsive">
                <table class="portal-doc-table">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th class="num">Qty</th>
                            <th class="num">Amount</th>
                            <th class="num">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoice->items as $item)
                            <tr>
                                <td>{{ $item->description }}</td>
                                <td class="num">{{ $item->quantity }}</td>
                                <td class="num">${{ number_format($item->amount, 2) }}</td>
                                <td class="num">${{ number_format($item->total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="portal-doc-totals">
                <div class="row">
                    <span>Total</span>
                    <span>${{ number_format($invoice->total, 2) }}</span>
                </div>
                <div class="row">
                    <span>Paid</span>
                    <span>${{ number_format($invoice->amount_paid, 2) }}</span>
                </div>
                <div class="row balance">
                    <span>Balance</span>
                    <span>${{ number_format($invoice->balance_remaining, 2) }}</span>
                </div>
            </div>
        </div>

        @if ($invoice->payments->isNotEmpty())
            <div class="portal-card mb-3">
                <div class="portal-card-header">
                    <h2><i class="fas fa-clock-rotate-left"></i>Payment History</h2>
                </div>
                @foreach ($invoice->payments as $payment)
                    <div class="portal-payment-history-row">
                        <span>{{ optional($payment->paid_at)->format('j M Y') }} &middot; {{ ucfirst(str_replace('_', ' ', $payment->method)) }}</span>
                        <strong>${{ number_format($payment->amount, 2) }}</strong>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('portal.invoices.pdf', $invoice) }}" class="btn btn-portal-outline" data-portal-link-loading data-loading-text="Preparing PDF…">
                <i class="fas fa-download me-1"></i>Download PDF
            </a>
        </div>
    </div>

    <div class="col-lg-4">
        @if ($invoice->balance_remaining > 0)
            <div class="portal-card text-center">
                <p class="text-muted mb-2" style="font-size: 13.5px;">Amount Due</p>
                <h3 style="font-family: var(--font-display); font-weight: 800; color: var(--latin-navy-deep);">
                    ${{ number_format($invoice->balance_remaining, 2) }}
                </h3>
                <a href="{{ route('portal.invoices.pay', $invoice) }}" class="btn btn-portal-primary w-100 mt-2" data-portal-pay-link>
                    <i class="fas fa-credit-card me-1"></i>Pay Now
                </a>
            </div>
        @else
            <div class="portal-card text-center">
                <i class="fas fa-circle-check" style="font-size: 32px; color: var(--success);"></i>
                <p class="mt-2 mb-0 fw-bold" style="color: var(--latin-navy-deep);">Paid in full</p>
            </div>
        @endif
    </div>
</div>

@endsection

@push('scripts')
<script src="{{ asset('js/portal/pages/invoices-show.js') }}"></script>
@endpush
