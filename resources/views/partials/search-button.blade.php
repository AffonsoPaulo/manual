@use('AffonsoPaulo\Manual\Support\ManualIcon')
@use('AffonsoPaulo\Manual\Support\ManualText')
@if ($assetsEnabled)
<button type="button" class="manual-search-button" aria-label="{{ ManualText::get('search_label') }}" aria-keyshortcuts="Control+K Meta+K" data-search-open hidden>
    {!! ManualIcon::svg('search') !!}
    <span>{{ ManualText::get('search_placeholder') }}</span>
    @include('manual::partials.search-keys')
</button>
@endif
