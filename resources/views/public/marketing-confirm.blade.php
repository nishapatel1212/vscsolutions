@extends('layouts.public')

@section('title', 'Confirm subscription')

@section('content')

<div class="text-center mb-4">
    <img src="{{ asset(company('logo_dark_path')) }}" alt="{{ company('company_name') }} Logo" style="height:48px;">
    <h4 class="mt-3 mb-0">{{ company('company_name') }}</h4>
</div>

@if($contact)
    <div class="alert-soft alert-success text-center">
        <i class="fas fa-check-circle"></i>
        You're subscribed!
        @if($contact->first_name)
            Thanks for confirming, {{ $contact->first_name }}.
        @else
            Thanks for confirming!
        @endif
    </div>
@else
    <div class="alert-soft alert-danger text-center">
        <i class="fas fa-exclamation-circle"></i>
        This confirmation link is invalid or has already been used.
    </div>
@endif

@endsection
