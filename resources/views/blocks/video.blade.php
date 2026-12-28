@use('ServeraCloud\Manual\Support\ManualText')
@php($title = $options['title'] ?? ManualText::get('video'))
@if ($video === null)
{{-- An address that is not of a video. While app.debug is on, a message at the top of the page explains it. --}}
<p>{{ $title }}</p>
@else
<div class="manual-video">
    @if ($video->isFile)
    <video src="{{ $video->url }}" title="{{ $title }}" controls preload="metadata"></video>
    @else
    <iframe src="{{ $video->url }}" title="{{ $title }}" loading="lazy" allow="fullscreen; picture-in-picture; encrypted-media" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
    @endif
</div>
@endif
