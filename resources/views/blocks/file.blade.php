@use('AffonsoPaulo\Manual\Support\ManualIcon')
@use('AffonsoPaulo\Manual\Support\ManualText')
@if ($file === null)
{{-- An address that is not of a file. While app.debug is on, a message at the top of the page explains it. --}}
<p>{{ $options['title'] ?? ManualText::get('file') }}</p>
@else
<div class="manual-block">
    <a class="manual-card manual-card-wide manual-file" href="{{ $file->url }}" @if ($file->opens !== false) target="_blank" rel="noopener" @endif>
        <span class="manual-card-icon">{!! ManualIcon::svg($file->icon) !!}</span>
        <span class="manual-card-text">
            <strong>{{ $options['title'] ?? $file->name }}</strong>
            <span>{{ $file->details }}</span>
        </span>
        {!! ManualIcon::svg(match ($file->opens) { true => 'eye', false => 'download', null => 'arrow-right' }) !!}
        <span class="manual-visually-hidden">{{ match ($file->opens) { true => ManualText::get('file_open') . ' (' . ManualText::get('new_tab') . ')', false => ManualText::get('file_download'), null => '(' . ManualText::get('new_tab') . ')' } }}</span>
    </a>
</div>
@endif
