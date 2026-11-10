@extends('layouts.portal')

@section('title', 'Thanks')

@section('content')
<div class="portal-auth-shell">
    <div class="portal-auth-card text-center">
        <i class="fas fa-circle-check mb-3" style="font-size: 40px; color: var(--success);"></i>
        <h1 style="font-family: var(--font-display); font-size: 19px; font-weight: 800; color: var(--latin-navy-deep);">Thanks!</h1>
        <p class="text-muted">If that email matches an existing customer, check your inbox for a verification link. Otherwise, we'll be in touch shortly.</p>
        <a href="{{ route('portal.login') }}" class="btn btn-portal-primary">Back to login</a>
    </div>
</div>
@endsection
