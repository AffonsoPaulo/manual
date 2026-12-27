@extends('manual::layout')
@use('ServeraCloud\Manual\Support\ManualText')

@section('title', $document->isHomePage() ? $siteTitle : $document->title . ' · ' . $siteTitle)
@section('description', $document->description ?? '')

@section('content')
<div class="manual-content-wrap">
    <div class="manual-page">
        @include('manual::partials.breadcrumbs')

        <header class="manual-page-header" @if ($page->titleAnchor()) id="{{ $page->titleAnchor() }}" @endif>
            <h1>{{ $document->title }}</h1>
            @if ($document->description !== null)
            <p class="manual-meta">{{ $document->description }}</p>
            @endif
        </header>

        @include('manual::partials.toc', ['collapsible' => true])

        @php($article = $page->articleHtml())
        @if (trim($article) === '' && $page->children !== [])
        @include('manual::partials.children', ['children' => $page->children])
        @else
        <article class="manual-article">
            {!! $article !!}
        </article>
        @endif

        @if ($page->editUrl)
        <p class="manual-edit"><a href="{{ $page->editUrl }}">{{ ManualText::get('edit') }}</a></p>
        @endif

        @include('manual::partials.pagination')
    </div>

    @include('manual::partials.toc', ['collapsible' => false])
</div>
@endsection
