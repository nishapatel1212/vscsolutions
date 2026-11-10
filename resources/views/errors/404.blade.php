@if (request()->is('portal/*'))
@extends('layouts.portal')

@section('title', 'Page Not Found')

@section('content')
<div class="portal-error-shell">
    <div class="portal-error-card">
        <div class="code">404</div>
        <i class="fas fa-magnifying-glass mb-3" style="font-size: 32px; color: var(--latin-gold-dark);"></i>
        <h1 style="font-family: var(--font-display); font-size: 19px; font-weight: 800; color: var(--latin-navy-deep);">Page Not Found</h1>
        <p class="text-muted">The page you're looking for doesn't exist or may have moved.</p>
        <a href="{{ route('portal.dashboard') }}" class="btn btn-portal-primary">Back to Dashboard</a>
    </div>
</div>
@endsection
@else
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>404 Not Found</title>
</head>
<body style="font-family: Arial, sans-serif; text-align: center; padding: 80px 20px; color: #1f2937;">
    <h1>404 — Not Found</h1>
    <p>The page you're looking for doesn't exist.</p>
    <a href="{{ url('/') }}">Go to homepage</a>
</body>
</html>
@endif
