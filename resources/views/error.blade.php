@extends('manual::layout')
@use('ServeraCloud\Manual\Support\ManualText')

@section('title', ManualText::get('error_title') . ' · ' . $siteTitle)

@section('content')
<div class="manual-message">
    <h1>{{ ManualText::get('error_title') }}</h1>
    @if ($debug)
    <p class="manual-meta">{{ ManualText::get('error_debug') }}</p>
    <div class="manual-code"><div class="manual-code-head"><span>{{ ManualText::get('error_tag') }}</span></div><pre class="manual-code-block" data-overflow="wrap" tabindex="0"><code>{{ $message }}</code></pre></div>
    @else
    <p class="manual-meta">{{ $message }}</p>
    @endif
    <a href="{{ $homeUrl }}" class="manual-button">{{ ManualText::get('home') }}</a>
</div>
@endsection
