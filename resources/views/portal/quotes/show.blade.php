@extends('layouts.portal')

@section('title', 'Quote ' . $quote->quote_number)

@section('content')

<div class="portal-page-header">
    <div class="portal-breadcrumb"><a href="{{ route('portal.quotes.index') }}">My Quotes</a> / {{ $quote->quote_number }}</div>
    <div class="d-flex align-items-center flex-wrap gap-2">
        <h1 class="portal-page-title mb-0">Quote {{ $quote->quote_number }}</h1>
        @include('portal.partials.status-badge', ['status' => $quote->display_status])
    </div>
</div>

<div class="portal-card mb-3">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <div class="text-muted" style="font-size: 13.5px;">
            Quoted {{ optional($quote->quote_date)->format('D j M Y') }}
        </div>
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
                @foreach ($quote->items as $item)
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
        <div class="row grand">
            <span>Total</span>
            <span>${{ number_format($quote->total, 2) }}</span>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap gap-2">
    <a href="{{ route('portal.quotes.pdf', $quote) }}" class="btn btn-portal-outline" data-portal-link-loading data-loading-text="Preparing PDF…">
        <i class="fas fa-download me-1"></i>Download PDF
    </a>

    @if ($quote->status === 'sent')
        <button type="button" class="btn btn-portal-primary" data-portal-confirm-submit="acceptQuoteModal" data-portal-confirm-form="acceptQuoteForm">
            <i class="fas fa-check me-1"></i>Accept Quote
        </button>
        <button type="button" class="btn btn-portal-danger-outline" data-portal-confirm-submit="declineQuoteModal" data-portal-confirm-form="declineQuoteForm">
            <i class="fas fa-xmark me-1"></i>Decline Quote
        </button>

        <form id="acceptQuoteForm" method="POST" action="{{ route('portal.quotes.accept', $quote) }}" data-portal-form class="d-none">
            @csrf
        </form>
        <form id="declineQuoteForm" method="POST" action="{{ route('portal.quotes.decline', $quote) }}" data-portal-form class="d-none">
            @csrf
        </form>

        <div class="modal fade" id="acceptQuoteModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Accept this quote?</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">You're about to accept quote {{ $quote->quote_number }} for ${{ number_format($quote->total, 2) }}. We'll be notified right away.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-portal-outline" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-portal-primary" data-portal-confirm-ok>Yes, Accept Quote</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="declineQuoteModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Decline this quote?</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-0">Are you sure you want to decline quote {{ $quote->quote_number }}? You can contact us anytime if you change your mind.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-portal-outline" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-portal-danger-outline" data-portal-confirm-ok>Yes, Decline Quote</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

@endsection

@push('scripts')
<script src="{{ asset('js/portal/pages/quotes-show.js') }}"></script>
@endpush
