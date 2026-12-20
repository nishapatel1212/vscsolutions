@extends('layouts.app')

@section('title', 'Invoices')

@section('content_header')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title page-title-sm">Invoices</h1>
    </div>

    <button type="button" class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#createInvoiceModal">
        <i class="fas fa-plus"></i>
        Create Invoice
    </button>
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

<div class="panel">

    <div class="table-responsive">
        <table class="table data-table data-table-striped mb-0" id="invoiceTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Invoice No.</th>
                    <th>Date</th>
                    <th>Due Date</th>
                    <th>Client Name</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoices as $index => $invoice)
                    <tr>
                        <td>{{ $index + 1 }}</td>

                        <td>
                            <span class="quote-number">{{ $invoice->quote_number }}</span>
                        </td>

                        <td>
                            @if($invoice->quote_date)
                                {{ \Carbon\Carbon::parse($invoice->quote_date)->format('d/m/Y') }}
                            @endif
                        </td>

                        <td>
                            @if($invoice->due_date)
                                {{ \Carbon\Carbon::parse($invoice->due_date)->format('d/m/Y') }}
                            @endif
                        </td>

                        <td>{{ $invoice->customer_name }}</td>

                        <td>
                            <span class="total-amount">
                                AUD ${{ number_format($invoice->total ?? 0, 2) }}
                            </span>
                        </td>

                        <td>
                            <span class="status-badge status-{{ $invoice->payment_status }}">{{ ucfirst($invoice->payment_status) }}</span>
                        </td>

                        <td class="text-end">
                            <a href="{{ route('quote.showInvoice', $invoice->id) }}" class="btn-icon" title="View Invoice">
                                <i class="fas fa-eye"></i>
                            </a>

                            <a href="{{ route('quote.editInvoice', $invoice->id) }}" class="btn-icon btn-icon-edit" title="Edit Invoice">
                                <i class="fas fa-edit"></i>
                            </a>

                            <a href="{{ route('quote.pdf', $invoice->id) }}" class="btn-icon btn-icon-pdf" title="Download PDF">
                                <i class="fas fa-file-pdf"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

</div>

<div class="modal fade" id="createInvoiceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create Invoice from Quote</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                @if($availableQuotes->isEmpty())
                    <p class="text-muted mb-0">No quotes available to invoice — every quote already has an invoice, or there are no quotes yet.</p>
                @else
                    <label class="form-label">Select a quote</label>
                    <select class="form-control" id="createInvoiceQuoteSelect">
                        <option value="" disabled selected>Choose a quote...</option>
                        @foreach($availableQuotes as $availableQuote)
                            <option value="{{ route('quote.makeInvoice', $availableQuote->id) }}">
                                {{ $availableQuote->quote_number }} — {{ $availableQuote->customer_name }} (AUD ${{ number_format($availableQuote->total ?? 0, 2) }})
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                @if($availableQuotes->isNotEmpty())
                    <button type="button" class="btn btn-gold btn-sm" id="createInvoiceConfirmBtn">
                        <i class="fas fa-file-invoice-dollar"></i> Create Invoice
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(document).ready(function () {
    initDataTable('#invoiceTable', {
        order: [[0, 'desc']],
        language: {
            search: '',
            searchPlaceholder: 'Search invoices...',
            emptyTable: 'No invoices yet — create one from a quote first.'
        }
    });

    $('#createInvoiceConfirmBtn').on('click', function () {
        var url = $('#createInvoiceQuoteSelect').val();
        if (url) {
            window.location.href = url;
        }
    });
});
</script>
@endpush
