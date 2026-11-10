@extends('layouts.portal')

@section('title', 'Log in')

@section('content')
<div class="portal-auth-shell">
    <div class="portal-auth-card">
        <div class="portal-auth-logo">
            <img src="{{ asset(company('logo_path', company('favicon_path'))) }}" alt="{{ company('company_name') }} logo">
            <h1>{{ company('company_name') }}</h1>
            <p>Customer Portal</p>
        </div>

        <form method="POST" action="{{ route('portal.login.attempt') }}" data-portal-form>
            @csrf
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required autofocus>
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <div class="portal-password-field">
                    <input type="password" id="portal-login-password" name="password" class="form-control" required>
                    <button type="button" class="portal-password-toggle" data-portal-password-toggle="portal-login-password" aria-label="Show password"><i class="fas fa-eye"></i></button>
                </div>
            </div>
            <div class="form-check mb-3">
                <input type="checkbox" name="remember" class="form-check-input" id="remember">
                <label class="form-check-label" for="remember">Remember me</label>
            </div>
            <button type="submit" class="btn btn-portal-primary w-100" data-portal-submit data-loading-text="Logging in…">Log in</button>
        </form>

        <div class="portal-auth-links">
            <a href="{{ route('portal.password.request') }}">Forgot password?</a>
            <a href="{{ route('portal.register') }}">Create an account</a>
        </div>
    </div>
</div>
@endsection
