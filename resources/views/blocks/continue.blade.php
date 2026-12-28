@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
{{-- Filled in by ui.js with the last page this reader opened. --}}
<div class="manual-block" data-manual-continue hidden>
    <a class="manual-card manual-card-wide" href="#">
        @if (($options['icons'] ?? 'true') !== 'false')
        <span class="manual-card-icon">{!! ManualIcon::svg('history') !!}</span>
        @endif
        <span class="manual-card-text">
            <small>{{ $options['title'] ?? ManualText::get('continue') }}</small>
            <strong data-continue-title></strong>
            @if (($options['descriptions'] ?? 'true') !== 'false')
            <span data-continue-description></span>
            @endif
        </span>
        {!! ManualIcon::svg('arrow-right') !!}
    </a>
</div>
