@use('ServeraCloud\Manual\Support\ManualText')
@php($headings = $page->tableOfContents())
@if ($collapsible)
@if ($headings !== [])
<details class="manual-toc-compact">
    <summary>{{ ManualText::get('toc') }}</summary>
    <ul>
        @foreach ($headings as $heading)
        <li class="manual-toc-level-{{ $heading->level }}"><a href="#{{ $heading->anchor }}">{{ $heading->text }}</a></li>
        @endforeach
    </ul>
</details>
@endif
@else
<aside class="manual-toc" id="manual-toc">
    @if ($headings !== [])
    <nav class="manual-toc-inner" aria-labelledby="manual-toc-label" data-toc>
        <p class="manual-toc-label" id="manual-toc-label">{{ ManualText::get('toc') }}</p>
        <ul>
            @foreach ($headings as $heading)
            <li class="manual-toc-level-{{ $heading->level }}"><a href="#{{ $heading->anchor }}">{{ $heading->text }}</a></li>
            @endforeach
        </ul>
    </nav>
    @endif
</aside>
@endif
