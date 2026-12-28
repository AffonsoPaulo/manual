@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
@use('ServeraCloud\Manual\Support\ManualUrl')
@if ($links = array_filter((array) config('manual.links'), filled(...)))
<nav class="manual-links" aria-label="{{ ManualText::get('links') }}">
    @foreach ($links as $label => $url)
    <a href="{{ ManualUrl::application($url) }}" class="manual-menu-item">{!! ManualIcon::svg('log-out') !!}{{ $label }}</a>
    @endforeach
</nav>
@endif
