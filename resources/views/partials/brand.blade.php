@use('AffonsoPaulo\Manual\Support\ManualIcon')
@use('AffonsoPaulo\Manual\Support\ManualUrl')
<a href="{{ route('manual.document') }}" class="manual-brand" @if (config('manual.site_short_title')) title="{{ $siteTitle }}" aria-label="{{ config('manual.site_short_title') }} · {{ $siteTitle }}" @endif>
    @if (config('manual.theme.logo'))
    <img src="{{ ManualUrl::file(config('manual.theme.logo')) }}" alt="" class="manual-brand-logo">
    @else
    <span class="manual-brand-mark" aria-hidden="true">{!! ManualIcon::svg('file-text') !!}</span>
    @endif
    <span class="manual-brand-name">{{ config('manual.site_short_title') ?: $siteTitle }}</span>
</a>
