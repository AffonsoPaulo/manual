@use('ServeraCloud\Manual\Support\ManualAssets')
@use('ServeraCloud\Manual\Support\ManualText')
<!DOCTYPE html>
<html lang="{{ ManualText::htmlLang() }}" @if (ManualAssets::themeMode() !== 'auto') data-theme="{{ ManualAssets::themeMode() }}" @endif>

<head>
    @include('manual::partials.head')
</head>

<body @if (config('app.debug')) data-debug @endif>
    <a href="#manual-content" class="manual-skip-link">{{ ManualText::get('skip') }}</a>

    @include('manual::partials.topbar')

    <div class="manual-shell" data-search-endpoint="{{ $searchEndpoint }}" data-manual-texts="{{ json_encode(ManualText::forScript()) }}">
        @include('manual::partials.sidebar')

        <main class="manual-main" id="manual-content" tabindex="-1">
            @include('manual::partials.problems')
            @yield('content')
            @include('manual::partials.footer')
        </main>
    </div>

    <div class="manual-sidebar-overlay" data-sidebar-overlay></div>
    @stack('manual-scripts')
</body>

</html>
