@extends('layouts.app')

@section('title', 'Quote - ' . $quote->quote_number)

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h1 class="mb-0 page-title" style="font-size: 22px;">
        {{ $quote->type === 'invoice' ? 'Invoice' : 'Quote' }} {{ $quote->quote_number }}
        @if($quote->type === 'invoice')
            <span class="status-badge status-{{ $quote->payment_status }}">{{ ucfirst($quote->payment_status) }}</span>
        @else
            <span class="status-badge status-{{ $quote->display_status }}">{{ ucfirst($quote->display_status) }}</span>
        @endif
    </h1>

    <div class="d-flex flex-wrap gap-2">
        <a href="{{ $quote->type === 'invoice' ? route('invoice.index') : route('quote.index') }}" class="btn-icon-round btn-icon-gray" title="Back">
            <i class="fas fa-arrow-left"></i>
        </a>

        <a href="{{ $quote->type === 'invoice' ? route('quote.editInvoice', $quote->id) : route('quote.edit', $quote->id) }}" class="btn-icon-round btn-icon-gold" title="Edit">
            <i class="fas fa-edit"></i>
        </a>

        <a href="{{ route('quote.pdf', $quote->id) }}" class="btn-icon-round btn-icon-red" title="Download PDF">
            <i class="fas fa-file-pdf"></i>
        </a>

        @if($quote->type !== 'invoice')
            <a href="{{ route('jobs.create', ['quote_id' => $quote->id]) }}" class="btn-icon-round btn-icon-gold" title="Schedule Job">
                <i class="fas fa-calendar-check"></i>
            </a>

            @if($quote->invoiceCopy)
                <a href="{{ route('quote.showInvoice', $quote->invoiceCopy->id) }}" class="btn-icon-round btn-icon-gold" title="View Invoice">
                    <i class="fas fa-file-invoice"></i>
                </a>
            @else
                <a href="{{ route('quote.makeInvoice', $quote->id) }}" class="btn-icon-round btn-icon-gold" title="Create Invoice">
                    <i class="fas fa-file-invoice-dollar"></i>
                </a>
            @endif
        @endif
    </div>
</div>

@if($quote->type !== 'invoice')
    <div class="d-flex flex-wrap gap-2 mt-3">
        @if($quote->status === 'draft')
            <form action="{{ route('quote.send', $quote->id) }}" method="POST" class="d-inline">
                @csrf
                <label class="d-inline-flex align-items-center gap-1 me-2" style="font-size:13px;">
                    <input type="checkbox" name="send_sms" value="1"> Also SMS
                </label>
                <button type="submit" class="btn btn-gold btn-sm">
                    <i class="fas fa-paper-plane"></i> Send to Customer
                </button>
            </form>
        @elseif($quote->status === 'sent')
            <form action="{{ route('quote.accept', $quote->id) }}" method="POST" class="d-inline" data-confirm="Mark this quote as accepted?">
                @csrf
                <button type="submit" class="btn btn-sm" style="background:#e8f8ee; color:#1a7f45; border:1px solid #1a7f45;">
                    <i class="fas fa-check"></i> Mark Accepted
                </button>
            </form>
            <form action="{{ route('quote.decline', $quote->id) }}" method="POST" class="d-inline" data-confirm="Mark this quote as declined?">
                @csrf
                <button type="submit" class="btn btn-sm" style="background:#fde8e8; color:#c0392b; border:1px solid #c0392b;">
                    <i class="fas fa-times"></i> Mark Declined
                </button>
            </form>
        @elseif($quote->status === 'accepted' && $quote->accepted_at)
            <span class="text-muted" style="font-size:13px;">Accepted {{ $quote->accepted_at->format('d/m/Y g:ia') }}@if($quote->acceptedBy) by {{ $quote->acceptedBy->name }}@endif</span>
        @elseif($quote->status === 'declined' && $quote->declined_at)
            <span class="text-muted" style="font-size:13px;">Declined {{ $quote->declined_at->format('d/m/Y g:ia') }}@if($quote->declinedBy) by {{ $quote->declinedBy->name }}@endif</span>
        @endif
    </div>
@endif
@endsection

@section('content')

    <div class="quote-container" id="printQuote">

        {{-- HEADER --}}
        <div class="row align-items-center">

            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <img src="{{ asset(company('logo_dark_path')) }}" alt="{{ company('company_name') }} Logo" class="company-logo me-3">

                    {{-- <div class="quote-title">QUOTE</div> --}}
                </div>
            </div>

            <div class="col-md-6 text-md-end">
                <div class="company-name">{{ company('company_name') }}</div>

                <div class="company-details">
                    {{ company('address') }}<br>
                    {{ company('email') }}<br>
                    ABN {{ company('abn') }}<br>
                    <span class="rec-number">REC: {{ company('rec_number') }}</span>
                </div>
            </div>

        </div>

        <hr class="quote-divider">

        {{-- CUSTOMER + QUOTE DETAILS --}}
        <div class="row mb-4">

            <div class="col-md-7">
                <div class="section-label">Quote To</div>

                <div class="customer-name">{{ $quote->customer_name }}</div>

                <div class="customer-details">
                    @if(!empty($quote->customer_address))
                        {!! nl2br(e($quote->customer_address)) !!}
                    @endif

                    @if(!empty($quote->customer_phone))
                        <br><strong>Phone:</strong> {{ $quote->customer_phone }}
                    @endif

                    @if(!empty($quote->customer_email))
                        <br><strong>Email:</strong> {{ $quote->customer_email }}
                    @endif
                </div>
            </div>

            <div class="col-md-5 mt-4 mt-md-0 text-md-end">
                <div class="quote-info-row">
                    <div class="quote-info-label">{{ $quote->type === 'invoice' ? 'Invoice No.' : 'Quote No.' }}</div>
                    <strong>{{ $quote->quote_number }}</strong>
                </div>

                <div class="quote-info-row">
                    <span class="quote-info-label">Date</span><br>
                    <strong>{{ \Carbon\Carbon::parse($quote->quote_date)->format('d/m/Y') }}</strong>
                </div>
            </div>

        </div>

        {{-- QUOTE ITEMS --}}
        <div class="quote-table-wrap">
            <table class="table quote-table">
                <thead>
                    <tr>
                        <th>Activity Description</th>
                        <th width="10%" class="text-center">Qty</th>
                        <th width="18%" class="text-end">Amount</th>
                        <th width="18%" class="text-end">Total</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach($quote->items as $item)
                        <tr>
                            <td class="description-cell">{!! nl2br(e($item->description)) !!}</td>
                            <td class="quantity-cell">{{ $item->quantity }}</td>
                            <td class="amount-cell">${{ number_format($item->amount ?? 0, 2) }}</td>
                            <td class="total-cell">${{ number_format($item->total ?? (($item->amount ?? 0) * $item->quantity), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- TOTALS --}}
        <div class="row justify-content-end">
            <div class="col-md-5">
                <table class="table totals-table">
                    <tr>
                        <th>Subtotal</th>
                        <td class="text-end">${{ number_format($quote->subtotal ?? 0, 2) }}</td>
                    </tr>

                    <tr>
                        <th>GST</th>
                        <td class="text-end">${{ number_format($quote->tax ?? 0, 2) }}</td>
                    </tr>

                    <tr class="total-row">
                        <th>Total</th>
                        <td class="text-end grand-total">AUD ${{ number_format($quote->total ?? 0, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>

        {{-- PAYMENT + NOTES --}}
        <div class="row">

            <div class="col-md-6">
                <div class="info-block">
                    <div class="info-block-title">
                        <i class="fas fa-university me-1"></i> Payment Methods
                    </div>

                    <div class="info-block-body">
                        <strong>{{ company('bank_name') }}</strong><br>
                        Name: {{ company('bank_account_name') }}<br>
                        BSB: {{ company('bank_bsb') }}<br>
                        Account: {{ company('bank_account_number') }}
                    </div>

                    <div class="payment-reference">
                        {{ company('payment_reference_note') }}
                    </div>
                </div>
            </div>

            @if(!empty($quote->notes))
                <div class="col-md-6">
                    <div class="info-block">
                        <div class="info-block-title">
                            <i class="fas fa-sticky-note me-1"></i> Notes
                        </div>

                        <div class="info-block-body">{!! nl2br(e($quote->notes)) !!}</div>
                    </div>
                </div>
            @endif

        </div>

        {{-- FOOTER --}}
        <div class="quote-footer">
            Thank you for your business!

            <div class="quote-footer-small">
                {{ company('company_name') }} &nbsp;|&nbsp; REC: {{ company('rec_number') }} &nbsp;|&nbsp; {{ company('email') }}
            </div>
        </div>

    </div>

    @if($quote->type === 'invoice')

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

        <div class="row mt-4">

            <div class="col-md-6">
                <div class="panel mb-4">
                    <div class="panel-header">
                        <h5><i class="fas fa-receipt me-2"></i> Payments</h5>
                    </div>

                    <div class="p-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Paid so far</span>
                            <strong>${{ number_format($quote->amount_paid, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Balance remaining</span>
                            <strong>${{ number_format($quote->balance_remaining, 2) }}</strong>
                        </div>

                        @if($quote->payments->isNotEmpty())
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Method</th>
                                        <th>Reference</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($quote->payments as $payment)
                                        <tr>
                                            <td>{{ $payment->paid_at->format('d/m/Y') }}</td>
                                            <td>{{ ucfirst(str_replace('_', ' ', $payment->method)) }}</td>
                                            <td>{{ $payment->reference ?? '—' }}</td>
                                            <td class="text-end">${{ number_format($payment->amount, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <p class="text-muted mb-0">No payments recorded yet.</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="panel mb-4">
                    <div class="panel-header">
                        <h5><i class="fas fa-hand-holding-dollar me-2"></i> Record Payment</h5>
                    </div>

                    <div class="p-4">
                        @if($quote->balance_remaining <= 0)
                            <p class="text-muted mb-0">This invoice is fully paid.</p>
                        @else
                            @if(!empty($quote->customer_email))
                                <form action="{{ route('quote.payments.resendLink', $quote->id) }}" method="POST" class="mb-3">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-link"></i> Resend Payment Link
                                    </button>
                                </form>
                            @endif
                            <form action="{{ route('quote.payments.store', $quote->id) }}" method="POST">
                                @csrf
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Amount <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0.01" max="{{ $quote->balance_remaining }}" name="amount" class="form-control" value="{{ old('amount', $quote->balance_remaining) }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Method <span class="text-danger">*</span></label>
                                        <select name="method" class="form-control" required>
                                            <option value="cash" {{ old('method') == 'cash' ? 'selected' : '' }}>Cash</option>
                                            <option value="bank_transfer" {{ old('method') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                            <option value="card" {{ old('method') == 'card' ? 'selected' : '' }}>Card</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Date <span class="text-danger">*</span></label>
                                        <input type="date" name="paid_at" class="form-control" value="{{ old('paid_at', now()->format('Y-m-d')) }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Reference</label>
                                        <input type="text" name="reference" class="form-control" value="{{ old('reference') }}" placeholder="Receipt / transfer ref">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Notes</label>
                                        <textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-gold mt-3">
                                    <i class="fas fa-save"></i> Record Payment
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>

        </div>

    @endif

@endsection