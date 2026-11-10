@extends('layouts.portal')

@section('title', 'Set Up Your Account')

@section('content')
<div class="portal-auth-shell">
    <div class="portal-auth-card">
        <div class="portal-auth-logo">
            <img src="{{ asset(company('logo_path', company('favicon_path'))) }}" alt="{{ company('company_name') }} logo">
            <h1>Welcome, {{ $customer->name }}</h1>
            <p>Set a password to access your {{ company('company_name') }} portal account.</p>
        </div>

        <form method="POST" action="{{ url()->full() }}" data-portal-form>
            @csrf
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="portal-password-field">
                    <input type="password" id="portal-invite-password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                    <button type="button" class="portal-password-toggle" data-portal-password-toggle="portal-invite-password" aria-label="Show password"><i class="fas fa-eye"></i></button>
                </div>
                @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm Password</label>
                <div class="portal-password-field">
                    <input type="password" id="portal-invite-password-confirmation" name="password_confirmation" class="form-control" required>
                    <button type="button" class="portal-password-toggle" data-portal-password-toggle="portal-invite-password-confirmation" aria-label="Show password"><i class="fas fa-eye"></i></button>
                </div>
            </div>
            <button type="submit" class="btn btn-portal-primary w-100" data-portal-submit data-loading-text="Setting up…">Set Password</button>
        </form>
    </div>
</div>
@endsection
