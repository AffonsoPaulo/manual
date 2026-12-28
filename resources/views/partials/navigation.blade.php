@use('AffonsoPaulo\Manual\Support\ManualIcon')
@use('AffonsoPaulo\Manual\Support\ManualText')
<ul class="manual-nav-list">
    @foreach ($items as $item)
    @php($hasIcon = ManualIcon::exists($item['icon'] ?? null))
    @if ($item['children'] === [])
    <li class="manual-nav-page {{ $item['color'] ?? '' }}">
        <a href="{{ $item['url'] }}" class="manual-nav-item" @if ($item['active']) aria-current="page" @endif>@if ($hasIcon){!! ManualIcon::svg($item['icon']) !!}@endif{{ $item['label'] }}</a>
    </li>
    @else
    {{-- Sections of the first level start open. The others open on the way to the current page. --}}
    @php($expanded = $item['expanded'] || $item['active'] || ($level ?? 0) === 0)
    <li class="manual-nav-group {{ $item['color'] ?? '' }}" @if ($item['expanded'] || $item['active']) data-current @endif>
        <div class="manual-nav-row">
            @if ($item['url'])
            <a href="{{ $item['url'] }}" class="manual-nav-item" @if ($item['active']) aria-current="page" @endif>@if ($hasIcon)<span class="manual-nav-icon">{!! ManualIcon::svg($item['icon']) !!}</span>@endif{{ $item['label'] }}</a>
            @if ($assetsEnabled)
            <button type="button" class="manual-nav-toggle" data-nav-toggle aria-expanded="{{ $expanded ? 'true' : 'false' }}" aria-label="{{ ManualText::get('nav_toggle', ['section' => $item['label']]) }}">{!! ManualIcon::svg('chevron-down') !!}</button>
            @endif
            @else
            <button type="button" class="manual-nav-item manual-nav-toggle-wide" data-nav-toggle aria-expanded="{{ $expanded ? 'true' : 'false' }}">
                <span>{{ $item['label'] }}</span>
                {!! ManualIcon::svg('chevron-down') !!}
            </button>
            @endif
        </div>
        <div class="manual-nav-children" @if (! $expanded) data-folded @endif>
            @include('manual::partials.navigation', ['items' => $item['children'], 'level' => ($level ?? 0) + 1])
        </div>
    </li>
    @endif
    @endforeach
</ul>
