<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Portal') — {{ company('company_name') }}</title>

    <link rel="icon" href="{{ asset(company('favicon_path')) }}">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Sora:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">

    @stack('styles')
</head>

<body class="portal-body">

@auth('customer')
    @php
        $portalNavLinks = [
            'portal.dashboard' => ['label' => 'Dashboard', 'icon' => 'fa-gauge-high', 'route' => 'portal.dashboard'],
            'portal.quotes.*' => ['label' => 'Quotes', 'icon' => 'fa-file-lines', 'route' => 'portal.quotes.index'],
            'portal.invoices.*' => ['label' => 'Invoices', 'icon' => 'fa-file-invoice-dollar', 'route' => 'portal.invoices.index'],
            'portal.jobs.*' => ['label' => 'Jobs', 'icon' => 'fa-calendar-check', 'route' => 'portal.jobs.index'],
            'portal.reports.*' => ['label' => 'Safety Reports', 'icon' => 'fa-shield-halved', 'route' => 'portal.reports.index'],
        ];
    @endphp

    <header class="portal-header">
        <div class="portal-header-inner">
            <a href="{{ route('portal.dashboard') }}" class="portal-brand">
                <img src="{{ asset(company('logo_path', company('favicon_path'))) }}" alt="{{ company('company_name') }}">
            </a>

            <nav class="portal-nav" data-portal-nav>
                @foreach ($portalNavLinks as $pattern => $link)
                    <a href="{{ route($link['route']) }}" class="portal-nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}">
                        <i class="fas {{ $link['icon'] }}"></i> {{ $link['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="portal-header-right">
                <div class="dropdown">
                    <button class="portal-user-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="portal-user-avatar">{{ strtoupper(substr(auth('customer')->user()->name ?: 'C', 0, 1)) }}</span>
                        <span class="d-none d-sm-inline">{{ Str::limit(auth('customer')->user()->name, 18) }}</span>
                        <i class="fas fa-chevron-down" style="font-size:10px;"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('portal.profile.edit') }}"><i class="fas fa-user me-2"></i>Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('portal.logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item"><i class="fas fa-right-from-bracket me-2"></i>Log out</button>
                            </form>
                        </li>
                    </ul>
                </div>

                <button class="portal-hamburger" type="button" data-portal-nav-toggle aria-label="Toggle navigation" aria-expanded="false">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </header>
@endauth

<main class="portal-main">
    @if (session('success'))
        <div class="portal-alert portal-alert-success alert alert-dismissible fade show" data-portal-alert role="alert">
            <i class="fas fa-circle-check"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="portal-alert portal-alert-danger alert alert-dismissible fade show" data-portal-alert role="alert">
            <i class="fas fa-circle-exclamation"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('status'))
        <div class="portal-alert portal-alert-info alert alert-dismissible fade show" data-portal-alert role="alert">
            <i class="fas fa-circle-info"></i>
            <div>{{ session('status') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="portal-alert portal-alert-danger alert alert-dismissible fade show" data-portal-alert role="alert">
            <i class="fas fa-circle-exclamation"></i>
            <div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @hasSection('page-header')
        <div class="portal-page-header">
            @yield('page-header')
        </div>
    @endif

    @yield('content')
</main>

@auth('customer')
    <footer class="portal-footer">
        <div class="portal-footer-inner">
            <span class="portal-footer-copy">&copy; {{ date('Y') }} {{ company('company_name') }}</span>
            <span class="portal-footer-contact">
                @if (company('phone'))<a href="tel:{{ company('phone') }}"><i class="fas fa-phone"></i> {{ company('phone') }}</a>@endif
                @if (company('email'))<a href="mailto:{{ company('email') }}"><i class="fas fa-envelope"></i> {{ company('email') }}</a>@endif
            </span>
            <button type="button" class="portal-back-to-top" data-portal-back-to-top aria-label="Back to top">
                <i class="fas fa-arrow-up"></i>
            </button>
        </div>
    </footer>

    <nav class="portal-bottom-tabs">
        @foreach ($portalNavLinks as $pattern => $link)
            <a href="{{ route($link['route']) }}" class="portal-bottom-tab {{ request()->routeIs($pattern) ? 'active' : '' }}">
                <i class="fas {{ $link['icon'] }}"></i>
                <span>{{ $link['label'] }}</span>
            </a>
        @endforeach
    </nav>
@endauth

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/portal.js') }}"></script>

@stack('scripts')

</body>
</html>
