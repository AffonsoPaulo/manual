@use('ServeraCloud\Manual\Support\ManualDisplay')
@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
<!DOCTYPE html>
<html lang="{{ ManualText::htmlLang() }}" @foreach (ManualDisplay::attributes() as $name => $value) {{ $name }}="{{ $value }}" @endforeach>

<head>
    @include('manual::partials.head')
</head>

<body @if (config('app.debug')) data-debug="{{ $version ?? '' }}" @endif>
    <a href="#manual-content" class="manual-skip-link">{{ ManualText::get('skip') }}</a>

    @include('manual::partials.topbar')

    <div class="manual-shell" data-search-endpoint="{{ $searchEndpoint }}" data-manual-home="{{ route('manual.document') }}" data-video-controls="{{ implode(' ', ManualDisplay::videoControls()) }}" data-manual-texts="{{ json_encode(ManualText::forScript()) }}">
        @include('manual::partials.sidebar')

        @if (ManualDisplay::header() === 'split')
        <div class="manual-strip">
            @if ($assetsEnabled)
            <button type="button" class="manual-icon-button manual-sidebar-show" aria-label="{{ ManualText::get('nav_show') }}" title="{{ ManualText::get('nav_show') }}" aria-controls="manual-sidebar" aria-expanded="false" data-sidebar-show>{!! ManualIcon::svg('panel-left') !!}</button>
            @endif
            <div class="manual-strip-start">
                @includeWhen($searchEndpoint, 'manual::partials.search-button')
                @includeWhen(ManualDisplay::socialPosition() === 'search', 'manual::partials.social')
            </div>
            <div class="manual-tools">
                @includeWhen(ManualDisplay::socialPosition() === 'end', 'manual::partials.social')
                @include('manual::partials.language-switcher')
                @include('manual::partials.theme-toggle')
                @include('manual::partials.reading-settings')
            </div>
        </div>
        @endif

        <main class="manual-main {{ $sectionColor ?? '' }}" id="manual-content" tabindex="-1">
            @include('manual::partials.problems')
            @yield('content')
            @include('manual::partials.footer')
        </main>
    </div>

    @if ($assetsEnabled)
    <div class="manual-sidebar-overlay" data-sidebar-overlay></div>
    @includeWhen($searchEndpoint, 'manual::partials.search')
    @include('manual::partials.shortcuts')
    <template data-manual-icons>
        @foreach (['arrow-up', 'captions', 'check', 'chevron-down', 'copy', 'download', 'file-text', 'hash', 'house', 'maximize', 'minimize', 'pause', 'picture-in-picture-2', 'play', 'rotate-ccw', 'rotate-cw', 'settings', 'volume-2', 'volume-x', 'wrap-text', 'x'] as $icon)
        {!! ManualIcon::svg($icon, 'manual-icon manual-icon-' . $icon) !!}
        @endforeach
    </template>
    @endif
    @stack('manual-scripts')
</body>

</html>
