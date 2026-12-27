@use('ServeraCloud\Manual\Support\ManualLanguages')
@use('ServeraCloud\Manual\Support\ManualText')
@if (ManualLanguages::switcher())
<details class="manual-languages" data-language-switcher>
    <summary class="manual-icon-button" aria-label="{{ ManualText::get('language') }}" title="{{ ManualText::get('language') }}">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <circle cx="8" cy="8" r="6.25" stroke="currentColor" stroke-width="1.4"/>
            <path d="M1.75 8h12.5M8 1.75c1.8 1.7 2.7 3.8 2.7 6.25S9.8 12.55 8 14.25C6.2 12.55 5.3 10.45 5.3 8S6.2 3.45 8 1.75Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/>
        </svg>
    </summary>
    <ul class="manual-languages-menu">
        @foreach (ManualLanguages::labels() as $language => $label)
        <li><a href="?{{ ManualLanguages::PARAMETER }}={{ rawurlencode($language) }}" class="manual-nav-item" lang="{{ str_replace('_', '-', $language) }}" rel="nofollow" @if ($language === ManualLanguages::current()) aria-current="true" @endif>{{ $label }}</a></li>
        @endforeach
    </ul>
</details>
@endif
