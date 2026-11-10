@if (request()->is('portal/*'))
@extends('layouts.portal')

@section('title', 'Something Went Wrong')

@section('content')
<div class="portal-error-shell">
    <div class="portal-error-card">
        <div class="code">500</div>
        <i class="fas fa-triangle-exclamation mb-3" style="font-size: 32px; color: var(--danger);"></i>
        <h1 style="font-family: var(--font-display); font-size: 19px; font-weight: 800; color: var(--latin-navy-deep);">Something Went Wrong</h1>
        <p class="text-muted">We hit an unexpected error. Please try again, or contact us if it keeps happening.</p>
        <a href="{{ route('portal.dashboard') }}" class="btn btn-portal-primary">Back to Dashboard</a>
    </div>
</div>
@endsection
@else
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>500 Server Error</title>
</head>
<body style="font-family: Arial, sans-serif; text-align: center; padding: 80px 20px; color: #1f2937;">
    <h1>500 — Server Error</h1>
    <p>Something went wrong on our end. Please try again shortly.</p>
    <a href="{{ url('/') }}">Go to homepage</a>
</body>
</html>
@endif
