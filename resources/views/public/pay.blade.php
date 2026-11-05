@extends('layouts.public')

@section('title', 'Pay Invoice ' . $invoice->quote_number)

@section('content')

<div class="text-center mb-4">
    <img src="{{ asset(company('logo_dark_path')) }}" alt="{{ company('company_name') }} Logo" style="height:48px;">
    <h4 class="mt-3 mb-0">{{ company('company_name') }}</h4>
</div>

<h5 class="mb-3">Invoice {{ $invoice->quote_number }}</h5>

<div class="d-flex justify-content-between mb-2">
    <span class="text-muted">Status</span>
    <span class="status-badge status-{{ $invoice->payment_status }}">{{ ucfirst($invoice->payment_status) }}</span>
</div>

<div class="d-flex justify-content-between mb-2">
    <span class="text-muted">Total</span>
    <strong>AUD ${{ number_format($invoice->total ?? 0, 2) }}</strong>
</div>

<div class="d-flex justify-content-between mb-2">
    <span class="text-muted">Paid so far</span>
    <strong>AUD ${{ number_format($invoice->amount_paid, 2) }}</strong>
</div>

<div class="d-flex justify-content-between mb-4">
    <span class="text-muted">Balance remaining</span>
    <strong>AUD ${{ number_format($invoice->balance_remaining, 2) }}</strong>
</div>

<hr>

@if($invoice->balance_remaining <= 0)
    <div class="alert-soft alert-success">
        <i class="fas fa-check-circle"></i>
        This invoice is fully paid. Thank you!
    </div>
@elseif($gateway->supportsOnlineCheckout())
    @if(!empty($details['checkout_url']))
        <a href="{{ $details['checkout_url'] }}" class="btn btn-gold btn-lg w-100">
            <i class="fas fa-credit-card"></i> Pay AUD ${{ number_format($invoice->balance_remaining, 2) }} online
        </a>
    @else
        <div class="alert-soft alert-danger">
            Online payment is currently unavailable — please use the bank details below or contact {{ company('company_name') }}.
        </div>
    @endif
@else
    <div class="info-block">
        <div class="info-block-title">
            <i class="fas fa-university me-1"></i> Pay by Bank Transfer
        </div>
        <div class="info-block-body">
            <strong>{{ $details['bank_name'] }}</strong><br>
            Name: {{ $details['bank_account_name'] }}<br>
            BSB: {{ $details['bank_bsb'] }}<br>
            Account: {{ $details['bank_account_number'] }}
        </div>
        <div class="payment-reference">
            {{ $details['payment_reference_note'] }}
        </div>
    </div>
@endif

<p class="text-muted text-center mt-4 mb-0" style="font-size:12px;">
    Questions? Contact {{ company('company_name') }} at {{ company('email') }}
</p>

@endsection
