{{--
    Shared favicon markup for every layout (app, guest, portal, public).
    White-label override: if a company has uploaded its own favicon_path
    (Settings > Company Profile), that single icon wins everywhere a
    browser would show a favicon; otherwise every layout falls back to
    this app's own generated favicon set (public/favicon.ico, etc.).
--}}
@if(company('favicon_path'))
    <link rel="icon" href="{{ asset(company('favicon_path')) }}">
@else
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v=1">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}?v=1">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v=1">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}?v=1">
@endif
<meta name="theme-color" content="#0b1f4d">
