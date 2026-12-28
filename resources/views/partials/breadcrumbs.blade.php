@use('ServeraCloud\Manual\Support\ManualText')
{{-- The sections above the page. The home page is in the menu, and the page itself is the title right below. --}}
@php($sections = array_filter(array_slice($breadcrumbs, 0, -1), fn ($breadcrumb): bool => $breadcrumb->url !== route('manual.document')))
@if ($sections !== [])
<nav class="manual-breadcrumbs" aria-label="{{ ManualText::get('breadcrumbs') }}">
    <ol>
        @foreach ($sections as $breadcrumb)
        <li>
            @if ($breadcrumb->url)
            <a href="{{ $breadcrumb->url }}">{{ $breadcrumb->title }}</a>
            @else
            <span>{{ $breadcrumb->title }}</span>
            @endif
        </li>
        @endforeach
    </ol>
</nav>
@endif
