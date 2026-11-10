@extends('layouts.portal')

@section('title', 'Register')

@section('content')
<div class="portal-auth-shell">
    <div class="portal-auth-card">
        <div class="portal-auth-logo">
            <img src="{{ asset(company('logo_path', company('favicon_path'))) }}" alt="{{ company('company_name') }} logo">
            <h1>{{ company('company_name') }}</h1>
            <p>Register for the customer portal</p>
        </div>

        <form method="POST" action="{{ route('portal.register.attempt') }}" data-portal-form>
            @csrf
            <div class="mb-3">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required>
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="portal-password-field">
                    <input type="password" id="portal-register-password" name="password" class="form-control @error('password') is-invalid @enderror" required>
                    <button type="button" class="portal-password-toggle" data-portal-password-toggle="portal-register-password" aria-label="Show password"><i class="fas fa-eye"></i></button>
                </div>
                @error('password') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm Password</label>
                <div class="portal-password-field">
                    <input type="password" id="portal-register-password-confirmation" name="password_confirmation" class="form-control" required>
                    <button type="button" class="portal-password-toggle" data-portal-password-toggle="portal-register-password-confirmation" aria-label="Show password"><i class="fas fa-eye"></i></button>
                </div>
            </div>
            <button type="submit" class="btn btn-portal-primary w-100" data-portal-submit data-loading-text="Submitting…">Register</button>
        </form>

        <div class="portal-auth-links justify-content-center">
            <a href="{{ route('portal.login') }}">Already have an account? Log in</a>
        </div>
    </div>
</div>
@endsection
