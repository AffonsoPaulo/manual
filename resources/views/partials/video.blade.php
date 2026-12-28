<div class="manual-video">
    @if ($video->isFile)
    <video src="{{ $video->url }}" title="{{ $title }}" controls preload="metadata"></video>
    @else
    <iframe src="{{ $video->url }}" title="{{ $title }}" loading="lazy" allow="fullscreen; picture-in-picture; encrypted-media" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
    @endif
</div>
