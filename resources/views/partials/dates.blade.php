@use('Illuminate\Support\Carbon')
@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
@php($published = $document->frontMatter['published'] ?? null)
@php($updated = $document->frontMatter['updated'] ?? null)
@php($updated = $updated === $published ? null : $updated)
@php($format = fn (string $date): string => Carbon::parse($date, 'UTC')->locale(ManualText::locale())->isoFormat('ll'))
@if ($published || $updated)
<p class="manual-dates">
    @if ($published)
    <span @if ($updated) title="{{ ManualText::get('published_title') }}" @endif>{!! ManualIcon::svg('calendar') !!}<span @if ($updated) class="manual-visually-hidden" @endif>{{ ManualText::get('published') }} </span><time datetime="{{ $published }}">{{ $format($published) }}</time></span>
    @endif
    @if ($updated)
    <span>{!! ManualIcon::svg('history') !!}{{ ManualText::get('updated') }} <time datetime="{{ $updated }}">{{ $format($updated) }}</time></span>
    @endif
</p>
@endif
