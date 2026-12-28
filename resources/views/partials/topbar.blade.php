@use('ServeraCloud\Manual\Support\ManualText')
<header class="manual-topbar">
    @if ($navigation !== [] || config('manual.links'))
    <button type="button" class="manual-icon-button" aria-label="{{ ManualText::get('nav_open') }}" aria-expanded="false" aria-controls="manual-sidebar" data-sidebar-toggle>
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M1.5 3.5h13M1.5 8h13M1.5 12.5h13" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
        </svg>
    </button>
    @endif
    <a href="{{ route('manual.document') }}" class="manual-topbar-title" @if (config('manual.site_short_title')) title="{{ $siteTitle }}" aria-label="{{ config('manual.site_short_title') }} · {{ $siteTitle }}" @endif>{{ config('manual.site_short_title') ?: $siteTitle }}</a>
    @if ($searchEndpoint)
    <button type="button" class="manual-icon-button" aria-label="{{ ManualText::get('search_label') }}" data-search-open>
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <circle cx="7" cy="7" r="4.75" stroke="currentColor" stroke-width="1.5"/>
            <path d="M10.6 10.6 14 14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
    </button>
    @endif
    @include('manual::partials.language-switcher')
    @include('manual::partials.theme-toggle')
</header>
