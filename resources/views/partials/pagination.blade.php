@use('ServeraCloud\Manual\Support\ManualText')
@if ($previousPage || $nextPage)
<nav class="manual-pagination" aria-label="{{ ManualText::get('pagination') }}">
    @if ($previousPage)
    <a href="{{ $previousPage['url'] }}" rel="prev" class="manual-pagination-prev">
        <span>{{ ManualText::get('previous') }}</span>
        <strong>{{ $previousPage['title'] }}</strong>
    </a>
    @endif
    @if ($nextPage)
    <a href="{{ $nextPage['url'] }}" rel="next" class="manual-pagination-next">
        <span>{{ ManualText::get('next') }}</span>
        <strong>{{ $nextPage['title'] }}</strong>
    </a>
    @endif
</nav>
@endif
