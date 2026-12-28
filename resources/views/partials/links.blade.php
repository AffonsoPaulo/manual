@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
@if (config('manual.links'))
<nav class="manual-links" aria-label="{{ ManualText::get('links') }}">
    @foreach (config('manual.links') as $label => $url)
    <a href="{{ url($url) }}" class="manual-menu-item">{!! ManualIcon::svg('log-out') !!}{{ $label }}</a>
    @endforeach
</nav>
@endif
