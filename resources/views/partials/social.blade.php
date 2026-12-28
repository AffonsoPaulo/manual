@use('AffonsoPaulo\Manual\Support\ManualDisplay')
@use('AffonsoPaulo\Manual\Support\ManualText')
@if (ManualDisplay::social() !== [])
<div class="manual-social" role="group" aria-label="{{ ManualText::get('social') }}">
    @foreach (ManualDisplay::social() as $item)
    <a class="manual-icon-button {{ $item['class'] }}" href="{{ $item['url'] }}" target="_blank" rel="noopener" title="{{ $item['label'] }}" aria-label="{{ $item['label'] }} ({{ ManualText::get('new_tab') }})">{!! $item['icon'] !!}</a>
    @endforeach
</div>
@endif
