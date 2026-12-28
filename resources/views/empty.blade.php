@extends('manual::layout')
@use('ServeraCloud\Manual\Support\ManualText')

@section('title', $siteTitle)

@section('content')
<div class="manual-message">
    <h1>{{ ManualText::get('empty_title') }}</h1>
    @if (config('app.debug'))
    <p class="manual-meta">{{ ManualText::get($hasPagesOutside ? 'empty_languages' : 'empty_debug') }}</p>
    @foreach ([...($hasPagesOutside ? [] : ['empty_init' => 'php artisan manual:init', 'empty_make' => 'php artisan manual:make index']), 'empty_path' => $sourcePath] as $text => $code)
    <h2>{{ ManualText::get($text) }}</h2>
    <div class="manual-code"><div class="manual-code-head"><span>{{ $loop->last ? '' : 'Terminal' }}</span></div><pre class="manual-code-block" tabindex="0"><code>{{ $code }}</code></pre></div>
    @endforeach
    @else
    <p class="manual-meta">{{ ManualText::get('empty_text') }}</p>
    @endif
</div>
@endsection
