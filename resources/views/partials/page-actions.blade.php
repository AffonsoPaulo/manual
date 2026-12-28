@use('AffonsoPaulo\Manual\Support\ManualIcon')
@use('AffonsoPaulo\Manual\Support\ManualText')
{{-- "full" at the end of the page, "list" beside the text and "icons" in the bar of small screens. --}}
@if ($page->actions !== [])
<div class="manual-page-actions manual-page-actions-{{ $style }}" role="group" aria-label="{{ ManualText::get('page_actions') }}">
    @foreach ($page->actions as $action)
    @if ($action === 'edit')
    <a href="{{ $page->editUrl }}" title="{{ ManualText::get('edit') }}">{!! ManualIcon::svg('pencil') !!}<span>{{ ManualText::get('edit') }}</span></a>
    @elseif ($assetsEnabled)
    <button type="button" title="{{ ManualText::get('copy_' . $action) }}" data-copy-page="{{ $action }}" hidden>{!! ManualIcon::svg($action === 'link' ? 'link' : 'copy') !!}<span>{{ ManualText::get('copy_' . $action) }}</span></button>
    @endif
    @endforeach
</div>
@endif
