@extends('manual::layout')
@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')

@section('title', ManualText::get('not_found_title') . ' · ' . $siteTitle)

@section('content')
<div class="manual-message">
    <h1>{{ ManualText::get('not_found_title') }}</h1>
    <p class="manual-meta">{{ ManualText::get($searchEndpoint ? 'not_found_text' : 'not_found_text_no_search') }}</p>
    @includeWhen($searchEndpoint, 'manual::partials.search-button')
    @php($sections = array_filter($navigation, fn (array $item): bool => $item['children'] !== [] && $item['url'] !== null))
    @if ($sections !== [])
    <ul class="manual-message-links">
        @foreach ($sections as $section)
        <li><a href="{{ $section['url'] }}">{{ $section['label'] }}{!! ManualIcon::svg('chevron-right') !!}</a></li>
        @endforeach
    </ul>
    @endif
    <a href="{{ $homeUrl }}" class="manual-button">{{ ManualText::get('home') }}</a>
</div>
@endsection
