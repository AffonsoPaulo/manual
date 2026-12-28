<div class="manual-block manual-hero @if ($aside === null) manual-hero-single @endif @if (($options['align'] ?? '') === 'center') manual-hero-center @endif">
    @if ($asideFirst)
    {{ $aside }}
    @endif
    <div class="manual-hero-text">
        {{ $content }}
    </div>
    @if ($aside !== null && ! $asideFirst)
    {{ $aside }}
    @endif
</div>
