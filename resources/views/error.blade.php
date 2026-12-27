@extends('manual::layout')
@use('ServeraCloud\Manual\Support\ManualText')

@section('title', ManualText::get('error_title') . ' · ' . $siteTitle)

@section('content')
<div class="manual-message">
    <p class="manual-message-tag manual-message-tag-error">{{ ManualText::get('error_tag') }}</p>
    <h1>{{ ManualText::get('error_title') }}</h1>
    @if ($debug)
    <p>{{ ManualText::get('error_debug') }}</p>
    <pre class="manual-message-detail" tabindex="0">{{ $message }}</pre>
    @else
    <p>{{ $message }}</p>
    @endif
    <a href="{{ $homeUrl }}" class="manual-button">{{ ManualText::get('home') }}</a>
</div>
@endsection
