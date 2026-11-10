@if (request()->is('portal/*'))
@extends('layouts.portal')

@section('title', 'Access Denied')

@section('content')
<div class="portal-error-shell">
    <div class="portal-error-card">
        <div class="code">403</div>
        <i class="fas fa-lock mb-3" style="font-size: 32px; color: var(--danger);"></i>
        <h1 style="font-family: var(--font-display); font-size: 19px; font-weight: 800; color: var(--latin-navy-deep);">Access Denied</h1>
        <p class="text-muted">You don't have permission to view this page, or it belongs to someone else's account.</p>
        <a href="{{ route('portal.dashboard') }}" class="btn btn-portal-primary">Back to Dashboard</a>
    </div>
</div>
@endsection
@else
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>403 Forbidden</title>
</head>
<body style="font-family: Arial, sans-serif; text-align: center; padding: 80px 20px; color: #1f2937;">
    <h1>403 — Forbidden</h1>
    <p>You don't have permission to access this page.</p>
    <a href="{{ url('/') }}">Go to homepage</a>
</body>
</html>
@endif
