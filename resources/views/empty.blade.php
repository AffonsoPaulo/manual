@extends('manual::layout')
@use('ServeraCloud\Manual\Support\ManualText')

@section('title', $siteTitle)

@section('content')
<div class="manual-message">
    <h1>{{ ManualText::get('empty_title') }}</h1>
    @if (config('app.debug'))
    <p>{{ ManualText::get('empty_debug') }}</p>
    <dl class="manual-steps">
        <dt>{{ ManualText::get('empty_init') }}</dt>
        <dd><code>php artisan manual:init</code></dd>
        <dt>{{ ManualText::get('empty_make') }}</dt>
        <dd><code>php artisan manual:make index</code></dd>
        <dt>{{ ManualText::get('empty_path') }}</dt>
        <dd><code>{{ $sourcePath }}</code></dd>
    </dl>
    @else
    <p>{{ ManualText::get('empty_text') }}</p>
    @endif
</div>
@endsection
