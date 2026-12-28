@extends('manual::layout')
@use('AffonsoPaulo\Manual\Support\ManualIcon')
@use('AffonsoPaulo\Manual\Support\ManualLanguages')
@use('AffonsoPaulo\Manual\Support\ManualText')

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
    {{-- Other characters would change in the name of the file, and so in the address of the page. With ".md", capital letters stay. --}}
    @if (config('app.debug') && preg_match('~^[\w./-]+$~D', $path ?? ''))
    <p>{{ ManualText::get('not_found_debug') }}</p>
    <div class="manual-code"><div class="manual-code-head"><span>Terminal</span></div><pre class="manual-code-block" tabindex="0"><code>php artisan manual:make {{ $path }}{{ preg_match('/[A-Z]/', $path) ? '.md' : '' }}{{ ManualLanguages::current() === null ? '' : ' --language=' . ManualLanguages::current() }}</code></pre></div>
    @endif
    <a href="{{ $homeUrl }}" class="manual-button">{{ ManualText::get('home') }}</a>
</div>
@endsection
