<a href="{{ route('manual.document') }}" class="manual-brand" @if (config('manual.site_short_title')) title="{{ $siteTitle }}" aria-label="{{ config('manual.site_short_title') }} · {{ $siteTitle }}" @endif>
    @if (config('manual.theme.logo'))
    <img src="{{ asset(config('manual.theme.logo')) }}" alt="" class="manual-brand-logo">
    @else
    <span class="manual-brand-mark" aria-hidden="true">
        <svg width="13" height="13" viewBox="0 0 13 13" fill="none">
            <path d="M2 3.5h9M2 6.5h5.5M2 9.5h7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
    </span>
    @endif
    <span class="manual-brand-name">{{ config('manual.site_short_title') ?: $siteTitle }}</span>
</a>
