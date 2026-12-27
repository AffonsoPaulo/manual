@use('ServeraCloud\Manual\Support\ManualText')
<ul class="manual-nav-list">
    @foreach ($items as $item)
    @php($expanded = $item['expanded'] || $item['active'])
    <li class="manual-nav-group">
        @if ($item['children'] === [])
        <a href="{{ $item['url'] }}" class="manual-nav-item" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
        @else
        <div class="manual-nav-row">
            @if ($item['url'])
            <a href="{{ $item['url'] }}" class="manual-nav-item" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
            <button type="button" class="manual-nav-toggle" data-nav-toggle aria-expanded="{{ $expanded ? 'true' : 'false' }}" aria-label="{{ ManualText::get('nav_toggle', ['section' => $item['label']]) }}">
                <svg width="10" height="10" viewBox="0 0 10 10" fill="none" aria-hidden="true"><path d="M3 1.5 6.5 5 3 8.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            @else
            <button type="button" class="manual-nav-item manual-nav-toggle-wide" data-nav-toggle aria-expanded="{{ $expanded ? 'true' : 'false' }}">
                <span>{{ $item['label'] }}</span>
                <svg width="10" height="10" viewBox="0 0 10 10" fill="none" aria-hidden="true"><path d="M3 1.5 6.5 5 3 8.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            @endif
        </div>
        <div class="manual-nav-children">
            @include('manual::partials.navigation', ['items' => $item['children']])
        </div>
        @endif
    </li>
    @endforeach
</ul>
