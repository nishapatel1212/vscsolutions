{{--
    Usage: @include('portal.partials.status-badge', ['status' => $quote->display_status])
    Colour mapping lives once in public/css/portal.css (.portal-badge-*).
    $status may be a free-text value (e.g. safety check status is a plain
    string field, not an enum) — slugify it for the CSS class and fall back
    to .portal-badge's own neutral default if no specific colour is mapped.
--}}
@php $slug = \Illuminate\Support\Str::slug($status, '_'); @endphp
<span class="portal-badge portal-badge-{{ $slug }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</span>
