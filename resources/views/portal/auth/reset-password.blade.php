@extends('layouts.portal')

@section('title', 'Reset Password')

@section('content')
<div class="portal-auth-shell">
    <div class="portal-auth-card">
        <div class="portal-auth-logo">
            <img src="{{ asset(company('logo_path', company('favicon_path'))) }}" alt="{{ company('company_name') }} logo">
            <h1>Set a new password</h1>
        </div>

        <form method="POST" action="{{ route('portal.password.update') }}" data-portal-form>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $email) }}" required>
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label">New Password</label>
                <div class="portal-password-field">
                    <input type="password" id="portal-reset-password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                    <button type="button" class="portal-password-toggle" data-portal-password-toggle="portal-reset-password" aria-label="Show password"><i class="fas fa-eye"></i></button>
                </div>
                @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm Password</label>
                <div class="portal-password-field">
                    <input type="password" id="portal-reset-password-confirmation" name="password_confirmation" class="form-control" required>
                    <button type="button" class="portal-password-toggle" data-portal-password-toggle="portal-reset-password-confirmation" aria-label="Show password"><i class="fas fa-eye"></i></button>
                </div>
            </div>
            <button type="submit" class="btn btn-portal-primary w-100" data-portal-submit data-loading-text="Resetting…">Reset Password</button>
        </form>
    </div>
</div>
@endsection
