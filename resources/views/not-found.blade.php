@extends('manual::layout')
@use('ServeraCloud\Manual\Support\ManualText')

@section('title', ManualText::get('not_found_title') . ' · ' . $siteTitle)

@section('content')
<div class="manual-message">
    <p class="manual-message-tag">404</p>
    <h1>{{ ManualText::get('not_found_title') }}</h1>
    <p>{{ ManualText::get($searchEndpoint ? 'not_found_text' : 'not_found_text_no_search') }}</p>
    <a href="{{ $homeUrl }}" class="manual-button">{{ ManualText::get('home') }}</a>
</div>
@endsection
