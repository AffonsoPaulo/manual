@use('AffonsoPaulo\Manual\Support\ManualIcon')
@use('AffonsoPaulo\Manual\Support\ManualText')
@if ($previousPage || $nextPage)
<nav class="manual-pagination" aria-label="{{ ManualText::get('pagination') }}">
    @if ($previousPage)
    <a href="{{ $previousPage['url'] }}" rel="prev" class="manual-pagination-prev">
        {!! ManualIcon::svg('arrow-left') !!}
        <span><small>{{ ManualText::get('previous') }}</small><strong>{{ $previousPage['title'] }}</strong></span>
    </a>
    @endif
    @if ($nextPage)
    <a href="{{ $nextPage['url'] }}" rel="next" class="manual-pagination-next">
        <span><small>{{ ManualText::get('next') }}</small><strong>{{ $nextPage['title'] }}</strong></span>
        {!! ManualIcon::svg('arrow-right') !!}
    </a>
    @endif
</nav>
@endif
