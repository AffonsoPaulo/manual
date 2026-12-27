@use('ServeraCloud\Manual\Support\ManualAssets')
@use('ServeraCloud\Manual\Support\ManualText')
@if ($assetsEnabled && ManualAssets::themeToggle())
<button type="button" class="manual-icon-button" data-theme-toggle aria-label="{{ ManualText::get('theme') }}" title="{{ ManualText::get('theme') }}" hidden>
    <svg class="manual-icon-moon" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
        <path d="M13.5 9.6A5.8 5.8 0 0 1 6.4 2.5a5.8 5.8 0 1 0 7.1 7.1Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/>
    </svg>
    <svg class="manual-icon-sun" width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
        <circle cx="8" cy="8" r="3" stroke="currentColor" stroke-width="1.4"/>
        <path d="M8 1v1.6M8 13.4V15M15 8h-1.6M2.6 8H1M12.95 3.05l-1.13 1.13M4.18 11.82l-1.13 1.13M12.95 12.95l-1.13-1.13M4.18 4.18 3.05 3.05" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
    </svg>
</button>
@endif
