@if (request()->is('portal/*'))
@extends('layouts.portal')

@section('title', 'Session Expired')

@section('content')
<div class="portal-error-shell">
    <div class="portal-error-card">
        <div class="code">419</div>
        <i class="fas fa-clock mb-3" style="font-size: 32px; color: #b45309;"></i>
        <h1 style="font-family: var(--font-display); font-size: 19px; font-weight: 800; color: var(--latin-navy-deep);">Session Expired</h1>
        <p class="text-muted">Your session timed out for your security. Please log in again.</p>
        <a href="{{ route('portal.login') }}" class="btn btn-portal-primary">Back to Login</a>
    </div>
</div>
@endsection
@else
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>419 Page Expired</title>
</head>
<body style="font-family: Arial, sans-serif; text-align: center; padding: 80px 20px; color: #1f2937;">
    <h1>419 — Page Expired</h1>
    <p>Your session has expired. Please go back and try again.</p>
    <a href="{{ url('/') }}">Go to homepage</a>
</body>
</html>
@endif
