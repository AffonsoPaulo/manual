@php($title = $options['title'] ?? '')
<section class="manual-tab" @if ($title !== '') data-tab="{{ $title }}" @endif>
    <p class="manual-tab-title">{{ $title }}</p>
    {{ $content }}
</section>
