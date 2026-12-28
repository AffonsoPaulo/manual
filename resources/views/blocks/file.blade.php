@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
@if ($file === null)
{{-- An address that is not of a file. While app.debug is on, a message at the top of the page explains it. --}}
<p>{{ $options['title'] ?? ManualText::get('file') }}</p>
@else
<div class="manual-block">
    <a class="manual-card manual-card-wide manual-file" href="{{ $file->url }}">
        <span class="manual-card-icon">{!! ManualIcon::svg($file->icon) !!}</span>
        <span class="manual-card-text">
            <strong>{{ $options['title'] ?? $file->name }}</strong>
            <span>{{ $file->details }}</span>
        </span>
        {!! ManualIcon::svg(match ($file->opens) { true => 'eye', false => 'download', null => 'arrow-right' }) !!}
        @if ($file->opens !== null)
        <span class="manual-visually-hidden">{{ ManualText::get($file->opens ? 'file_open' : 'file_download') }}</span>
        @endif
    </a>
</div>
@endif
