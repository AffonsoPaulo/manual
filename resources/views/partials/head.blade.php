@use('Illuminate\Support\Facades\Vite')
@use('ServeraCloud\Manual\Support\Favicon')
@use('ServeraCloud\Manual\Support\ManualAssets')
@use('ServeraCloud\Manual\Support\ManualDisplay')
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>@yield('title')</title>
@hasSection('description')
<meta name="description" content="@yield('description')">
@endif
@foreach (Favicon::links() as $link)
<link {!! implode(' ', array_map(fn (string $value, string $name): string => $name . '="' . e($value) . '"', $link, array_keys($link))) !!}>
@endforeach
@if ($assetsEnabled)
{{-- Blocking on purpose: applies the theme and the other choices of the reader before the first paint. --}}
<script src="{{ ManualAssets::url('theme.js') }}" @if (! ManualAssets::themeToggle()) data-no-theme @endif @if (Vite::cspNonce()) nonce="{{ Vite::cspNonce() }}" @endif></script>
<link rel="stylesheet" href="{{ ManualAssets::url('fonts.css') }}">
<link rel="stylesheet" href="{{ ManualAssets::url('layout.css') }}">
<link rel="stylesheet" href="{{ ManualAssets::url('manual.css') }}">
@endif
@php($css = ManualAssets::tokens() . ($sectionColors ?? '') . ManualDisplay::socialCss())
@if ($css !== '')
<style @if (Vite::cspNonce()) nonce="{{ Vite::cspNonce() }}" @endif>{!! $css !!}</style>
@endif
@foreach (ManualAssets::custom('css') as $href)
<link rel="stylesheet" href="{{ $href }}">
@endforeach
@if ($assetsEnabled)
<script src="{{ ManualAssets::url('ui.js') }}" defer @if (Vite::cspNonce()) nonce="{{ Vite::cspNonce() }}" @endif></script>
@endif
@foreach (ManualAssets::custom('js') as $src)
<script src="{{ $src }}" defer @if (Vite::cspNonce()) nonce="{{ Vite::cspNonce() }}" @endif></script>
@endforeach
@stack('manual-head')
