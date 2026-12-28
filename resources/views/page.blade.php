@extends('manual::layout')
@use('AffonsoPaulo\Manual\Support\ManualText')

@section('title', $document->isHomePage() ? $siteTitle : $document->title . ' · ' . $siteTitle)
@section('description', $document->description ?? '')

@section('content')
@php($article = $page->articleHtml())
@php($isSection = $document->isIndex && ! $document->isHomePage() && $page->tableOfContents() === [])
@unless ($isSection)
@include('manual::partials.toc', ['compact' => true])
@endunless
<div class="manual-page {{ $isSection ? 'manual-page-section' : 'manual-page-with-side' }}">
    <div class="manual-page-body">
        <header class="manual-page-header" @if ($page->titleAnchor()) id="{{ $page->titleAnchor() }}" @endif>
            @include('manual::partials.breadcrumbs')
            <h1>{{ $document->title }}</h1>
            @if ($document->description !== null)
            <p class="manual-meta">{{ $document->description }}</p>
            @endif
            @include('manual::partials.dates')
        </header>

        @if (trim($article) === '' && $page->children !== [])
        @include('manual::partials.children', ['children' => $page->children])
        @else
        <article class="manual-article">
            {!! $article !!}
        </article>
        @endif

        <footer class="manual-page-footer">
            @include('manual::partials.page-actions', ['style' => 'full'])
            @include('manual::partials.pagination')
        </footer>
    </div>

    @unless ($isSection)
    <aside class="manual-page-side">
        @include('manual::partials.toc', ['compact' => false])
        @include('manual::partials.page-actions', ['style' => 'list'])
        <a class="manual-to-top" href="#manual-content" data-to-top>{!! AffonsoPaulo\Manual\Support\ManualIcon::svg('arrow-up') !!}{{ ManualText::get('to_top') }}</a>
    </aside>
    @endunless
</div>
@if ($assetsEnabled && in_array('markdown', $page->actions, true))
<template data-page-markdown>{{ $page->markdown() }}</template>
@endif
@endsection
