@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
{{-- With the split header, only small screens show this bar. --}}
<header class="manual-topbar">
    <div class="manual-topbar-start">
        @if ($assetsEnabled && ($navigation !== [] || config('manual.links')))
        <button type="button" class="manual-icon-button" aria-label="{{ ManualText::get('nav_open') }}" title="{{ ManualText::get('nav_open') }}" aria-expanded="false" aria-controls="manual-sidebar" data-sidebar-toggle>{!! ManualIcon::svg('panel-left') !!}</button>
        @endif
        @include('manual::partials.brand')
    </div>
    @includeWhen($searchEndpoint, 'manual::partials.search-button')
    <div class="manual-tools">
        @include('manual::partials.social')
        @include('manual::partials.language-switcher')
        @include('manual::partials.theme-toggle')
        @include('manual::partials.reading-settings')
    </div>
</header>
