@extends('layouts.public')

@section('title', 'Unsubscribed')

@section('content')

<div class="text-center mb-4">
    <img src="{{ asset(company('logo_dark_path')) }}" alt="{{ company('company_name') }} Logo" style="height:48px;">
    <h4 class="mt-3 mb-0">{{ company('company_name') }}</h4>
</div>

@if($contact)
    <div class="alert-soft alert-success text-center">
        <i class="fas fa-check-circle"></i>
        You've been unsubscribed and won't receive any more marketing emails from us.
    </div>
@else
    <div class="alert-soft alert-danger text-center">
        <i class="fas fa-exclamation-circle"></i>
        This unsubscribe link is invalid.
    </div>
@endif

@endsection
