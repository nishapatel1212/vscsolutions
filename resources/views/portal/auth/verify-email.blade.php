@extends('layouts.portal')

@section('title', 'Verify Email')

@section('content')
<div class="portal-auth-shell">
    <div class="portal-auth-card text-center">
        <i class="fas fa-envelope mb-3" style="font-size: 36px; color: var(--latin-gold-dark);"></i>
        <h1 style="font-family: var(--font-display); font-size: 19px; font-weight: 800; color: var(--latin-navy-deep);">Please verify your email</h1>
        <p class="text-muted">We've sent a verification link to your email address. Please click it to continue.</p>

        <form method="POST" action="{{ route('portal.verification.send') }}" data-portal-form>
            @csrf
            <button type="submit" class="btn btn-portal-primary" data-portal-submit data-loading-text="Sending…">Resend verification email</button>
        </form>

        <form method="POST" action="{{ route('portal.logout') }}" class="mt-3">
            @csrf
            <button type="submit" class="btn btn-link text-muted">Log out</button>
        </form>
    </div>
</div>
@endsection
