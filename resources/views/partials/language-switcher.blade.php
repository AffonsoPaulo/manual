@use('AffonsoPaulo\Manual\Support\ManualIcon')
@use('AffonsoPaulo\Manual\Support\ManualLanguages')
@use('AffonsoPaulo\Manual\Support\ManualText')
@if (ManualLanguages::switcher())
<details class="manual-menu manual-languages" data-manual-menu data-language-switcher>
    <summary class="manual-icon-button" aria-label="{{ ManualText::get('language') }}" title="{{ ManualText::get('language') }}">
        {!! ManualIcon::svg('languages') !!}
        <span>{{ ManualLanguages::labels()[ManualLanguages::current()] ?? '' }}</span>
        {!! ManualIcon::svg('chevron-down') !!}
    </summary>
    <ul class="manual-menu-panel manual-menu-panel-small">
        @foreach (ManualLanguages::labels() as $language => $label)
        <li><a href="?{{ ManualLanguages::PARAMETER }}={{ rawurlencode($language) }}" class="manual-menu-item" lang="{{ str_replace('_', '-', $language) }}" rel="nofollow" @if ($language === ManualLanguages::current()) aria-current="true" @endif>{{ $label }}@if ($language === ManualLanguages::current()){!! ManualIcon::svg('check') !!}@endif</a></li>
        @endforeach
    </ul>
</details>
@endif
