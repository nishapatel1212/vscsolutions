@extends('layouts.portal')

@section('title', 'Forgot Password')

@section('content')
<div class="portal-auth-shell">
    <div class="portal-auth-card">
        <div class="portal-auth-logo">
            <img src="{{ asset(company('logo_path', company('favicon_path'))) }}" alt="{{ company('company_name') }} logo">
            <h1>Reset your password</h1>
            <p>We'll email you a link to set a new one.</p>
        </div>

        <form method="POST" action="{{ route('portal.password.email') }}" data-portal-form>
            @csrf
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required autofocus>
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="btn btn-portal-primary w-100" data-portal-submit data-loading-text="Sending…">Send reset link</button>
        </form>

        <div class="portal-auth-links justify-content-center">
            <a href="{{ route('portal.login') }}">Back to login</a>
        </div>
    </div>
</div>
@endsection
