@use('AffonsoPaulo\Manual\Support\ManualIcon')
@use('AffonsoPaulo\Manual\Support\ManualText')
@php($headings = $page->tableOfContents())
@if ($compact)
{{-- The bar at the top of the page on small screens. --}}
<div class="manual-outline">
    @if ($headings !== [])
    <details data-manual-menu data-outline>
        <summary><i class="manual-outline-progress"></i><span data-outline-current data-text="{{ ManualText::get('toc') }}">{{ ManualText::get('toc') }}</span>{!! ManualIcon::svg('chevron-down') !!}</summary>
        <nav class="manual-toc" aria-label="{{ ManualText::get('toc') }}" data-toc>
            <ul>
                @foreach ($headings as $heading)
                <li class="manual-toc-level-{{ $heading->level }}"><a href="#{{ $heading->anchor }}">{{ $heading->text }}</a></li>
                @endforeach
            </ul>
        </nav>
    </details>
    @else
    <strong>{{ $document->title }}</strong>
    @endif
    @include('manual::partials.page-actions', ['style' => 'icons'])
</div>
@elseif ($headings !== [])
<nav class="manual-toc" id="manual-toc" aria-labelledby="manual-toc-label" data-toc>
    <p class="manual-toc-label" id="manual-toc-label">{!! ManualIcon::svg('list') !!}{{ ManualText::get('toc') }}</p>
    <ul>
        @foreach ($headings as $heading)
        <li class="manual-toc-level-{{ $heading->level }}"><a href="#{{ $heading->anchor }}">{{ $heading->text }}</a></li>
        @endforeach
    </ul>
</nav>
@endif
