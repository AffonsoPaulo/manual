@extends('manual::layout')

@section('title', $siteTitle)
@section('description', $document->description ?? '')

@section('content')
<div class="manual-home manual-article">
    {{-- Whoever navigates by headings needs one, even when the page opens with cards. --}}
    @unless (str_contains($page->html, '<h1'))
    <h1 class="manual-visually-hidden">{{ $document->title }}</h1>
    @endunless
    {!! $page->html !!}
</div>
@endsection
