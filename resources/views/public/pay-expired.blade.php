@extends('layouts.public')

@section('title', 'Payment link expired')

@section('content')

<div class="text-center mb-4">
    <img src="{{ asset(company('logo_dark_path')) }}" alt="{{ company('company_name') }} Logo" style="height:48px;">
    <h4 class="mt-3 mb-0">{{ company('company_name') }}</h4>
</div>

<div class="alert-soft alert-danger text-center">
    <i class="fas fa-exclamation-circle"></i>
    This payment link has expired.
</div>

<p class="text-muted text-center">
    Please contact us and we'll send you a fresh one.
</p>

<div class="info-block">
    <div class="info-block-body text-center">
        @if(company('phone'))
            <div>Phone: <strong>{{ company('phone') }}</strong></div>
        @endif
        @if(company('email'))
            <div>Email: <strong>{{ company('email') }}</strong></div>
        @endif
    </div>
</div>

@endsection
