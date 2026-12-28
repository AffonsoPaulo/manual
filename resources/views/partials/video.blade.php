@use('AffonsoPaulo\Manual\Support\ManualText')
<div class="manual-video">
    @if ($video->isFile)
    <video src="{{ $video->url }}" title="{{ $title }}" controls preload="metadata">@if (! empty($subtitles))<track kind="captions" src="{{ $subtitles }}" srclang="{{ ManualText::htmlLang() }}" label="{{ ManualText::get('video_subtitles') }}">@endif</video>
    @else
    <iframe src="{{ $video->url }}" title="{{ $title }}" loading="lazy" allow="fullscreen; picture-in-picture; encrypted-media" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
    @endif
</div>
