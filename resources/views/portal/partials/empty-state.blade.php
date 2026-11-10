{{--
    Usage:
    @include('portal.partials.empty-state', [
        'icon' => 'fa-file-lines',
        'message' => 'No quotes yet.',
        'actionLabel' => 'Call us for a quote',
        'actionHref' => company('phone') ? 'tel:'.company('phone') : null,
    ])
--}}
<div class="portal-empty-state">
    <i class="fas {{ $icon ?? 'fa-inbox' }}"></i>
    <p>{{ $message }}</p>
    @isset($actionHref)
        @if ($actionHref)
            <a href="{{ $actionHref }}" class="btn btn-portal-outline">
                @if (!empty($actionIcon))<i class="fas {{ $actionIcon }} me-1"></i>@endif
                {{ $actionLabel ?? 'Contact us' }}
            </a>
        @endif
    @endisset
</div>
