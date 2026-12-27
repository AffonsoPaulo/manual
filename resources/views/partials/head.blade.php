@use('Illuminate\Support\Facades\Vite')
@use('ServeraCloud\Manual\Support\ManualAssets')
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title>@yield('title')</title>
@hasSection('description')
<meta name="description" content="@yield('description')">
@endif
@if ($assetsEnabled)
@if (ManualAssets::themeToggle())
{{-- Blocking on purpose: applies the saved theme before the first paint. --}}
<script src="{{ ManualAssets::url('theme.js') }}" @if (Vite::cspNonce()) nonce="{{ Vite::cspNonce() }}" @endif></script>
@endif
<link rel="stylesheet" href="{{ ManualAssets::url('fonts.css') }}">
<link rel="stylesheet" href="{{ ManualAssets::url('layout.css') }}">
<link rel="stylesheet" href="{{ ManualAssets::url('manual.css') }}">
@endif
@if (ManualAssets::tokens() !== '')
<style @if (Vite::cspNonce()) nonce="{{ Vite::cspNonce() }}" @endif>{!! ManualAssets::tokens() !!}</style>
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
