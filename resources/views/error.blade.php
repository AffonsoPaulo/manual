@extends('manual::layout')
@use('ServeraCloud\Manual\Support\ManualText')

@section('title', ManualText::get($wholeManual ? 'error_title' : 'error_page_title') . ' · ' . $siteTitle)

@section('content')
<div class="manual-message">
    <p class="manual-message-tag manual-message-tag-error">{{ ManualText::get('error_tag') }}</p>
    <h1>{{ ManualText::get($wholeManual ? 'error_title' : 'error_page_title') }}</h1>
    @if ($message)
    <p>{{ ManualText::get('error_debug') }}</p>
    <pre class="manual-message-detail" tabindex="0">{{ $message }}</pre>
    @else
    <p>{{ ManualText::get('error_public') }}</p>
    @endif
    @if (! $wholeManual)
    <a href="{{ $homeUrl }}" class="manual-button">{{ ManualText::get('home') }}</a>
    @endif
</div>
@endsection
