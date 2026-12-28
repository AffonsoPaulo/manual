@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
@if ($links = array_filter((array) config('manual.links'), filled(...)))
<nav class="manual-links" aria-label="{{ ManualText::get('links') }}">
    @foreach ($links as $label => $url)
    <a href="{{ url($url) }}" class="manual-menu-item">{!! ManualIcon::svg('log-out') !!}{{ $label }}</a>
    @endforeach
</nav>
@endif
