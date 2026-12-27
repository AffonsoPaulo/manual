@use('ServeraCloud\Manual\Support\ManualText')
@if (count($breadcrumbs) > 1)
<nav class="manual-breadcrumbs" aria-label="{{ ManualText::get('breadcrumbs') }}">
    <ol>
        @foreach ($breadcrumbs as $breadcrumb)
        <li>
            @if ($breadcrumb->url && ! $loop->last)
            <a href="{{ $breadcrumb->url }}">{{ $breadcrumb->title }}</a>
            @else
            <span @if ($loop->last) aria-current="page" @endif>{{ $breadcrumb->title }}</span>
            @endif
        </li>
        @endforeach
    </ol>
</nav>
@endif
