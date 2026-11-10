@extends('layouts.portal')

@section('title', 'Link Expired')

@section('content')
<div class="portal-error-shell">
    <div class="portal-error-card">
        <i class="fas fa-triangle-exclamation mb-3" style="font-size: 36px; color: #b45309;"></i>
        <h1 style="font-family: var(--font-display); font-size: 19px; font-weight: 800; color: var(--latin-navy-deep);">This link has expired</h1>
        <p class="text-muted">Please contact us and we'll send you a new one.</p>
        <p>
            @if (company('phone'))<a href="tel:{{ company('phone') }}"><i class="fas fa-phone me-1"></i>{{ company('phone') }}</a><br>@endif
            @if (company('email'))<a href="mailto:{{ company('email') }}"><i class="fas fa-envelope me-1"></i>{{ company('email') }}</a>@endif
        </p>
    </div>
</div>
@endsection
