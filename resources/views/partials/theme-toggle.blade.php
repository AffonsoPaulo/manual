@use('ServeraCloud\Manual\Support\ManualAssets')
@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
@if ($assetsEnabled && ManualAssets::themeToggle())
<button type="button" class="manual-icon-button manual-theme-toggle" data-theme-toggle aria-label="{{ ManualText::get('theme') }}" title="{{ ManualText::get('theme') }}" hidden>
    {!! ManualIcon::svg('sun', 'manual-icon manual-icon-light') !!}
    {!! ManualIcon::svg('moon', 'manual-icon manual-icon-dark') !!}
    {!! ManualIcon::svg('monitor', 'manual-icon manual-icon-system') !!}
</button>
@endif
