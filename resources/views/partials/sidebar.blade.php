@use('ServeraCloud\Manual\Support\ManualDisplay')
@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
<aside class="manual-sidebar" id="manual-sidebar">
    <button type="button" class="manual-icon-button manual-sidebar-close" aria-label="{{ ManualText::get('nav_close') }}" data-sidebar-close>{!! ManualIcon::svg('x') !!}</button>
    @if (ManualDisplay::header() === 'split')
    <div class="manual-sidebar-header">
        @include('manual::partials.brand')
        <button type="button" class="manual-icon-button" aria-label="{{ ManualText::get('nav_hide') }}" title="{{ ManualText::get('nav_hide') }}" aria-controls="manual-sidebar" aria-expanded="true" data-sidebar-hide>{!! ManualIcon::svg('panel-left') !!}</button>
    </div>
    @endif
    <div class="manual-sidebar-body">
        @if ($navigation !== [])
        <nav class="manual-nav" aria-label="{{ ManualText::get('nav_label') }}">
            @include('manual::partials.navigation', ['items' => $navigation])
        </nav>
        @endif
    </div>
    <div class="manual-sidebar-footer">
        @include('manual::partials.social')
        @include('manual::partials.links')
    </div>
</aside>
