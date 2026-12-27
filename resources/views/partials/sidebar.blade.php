@use('ServeraCloud\Manual\Support\ManualText')
<aside class="manual-sidebar" id="manual-sidebar">
    <div class="manual-sidebar-header">
        <div class="manual-sidebar-title">
            @include('manual::partials.brand')
            @include('manual::partials.language-switcher')
            @include('manual::partials.theme-toggle')
            <button type="button" class="manual-icon-button manual-sidebar-close" aria-label="{{ ManualText::get('nav_close') }}" data-sidebar-close>
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="m3.5 3.5 9 9m0-9-9 9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                </svg>
            </button>
        </div>
        @includeWhen($searchEndpoint, 'manual::partials.search')
    </div>
    <div class="manual-sidebar-body">
        @if ($navigation !== [])
        <nav class="manual-nav" aria-label="{{ ManualText::get('nav_label') }}">
            @include('manual::partials.navigation', ['items' => $navigation])
        </nav>
        @endif
        @include('manual::partials.links')
    </div>
</aside>
