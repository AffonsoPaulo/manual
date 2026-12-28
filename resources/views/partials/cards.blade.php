@use('Illuminate\Support\Str')
@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
@use('ServeraCloud\Manual\Support\SectionColor')
@if ($cards !== [])
<ul class="manual-block manual-cards" data-columns="{{ min(max($columns ?? 3, 1), 4, count($cards)) }}">
    @foreach ($cards as $card)
    <li class="{{ SectionColor::cssClass($card['color'] ?? null) }}">
        <a class="manual-card" href="{{ $card['url'] }}" @if ($card['newTab'] ?? false) target="_blank" rel="noopener" title="{{ Str::ucfirst(ManualText::get('new_tab')) }}" @endif>
            @if (($icons ?? true) && ! empty($card['image']))
            <span class="manual-card-image">
                @if (! empty($card['image']['dark']) && config('manual.assets.enabled', true))
                <img class="manual-only-light" src="{{ $card['image']['light'] }}" alt="" loading="lazy">
                <img class="manual-only-dark" src="{{ $card['image']['dark'] }}" alt="" loading="lazy">
                @else
                <img src="{{ $card['image']['light'] }}" alt="" loading="lazy">
                @endif
            </span>
            @elseif (($icons ?? true) && ManualIcon::exists($card['icon'] ?? null))
            <span class="manual-card-icon">{!! ManualIcon::svg($card['icon']) !!}</span>
            @endif
            <span class="manual-card-text">
                <strong>{{ $card['title'] }}</strong>
                @if (($descriptions ?? true) && filled($card['description'] ?? null))
                <span>{{ $card['description'] }}</span>
                @endif
            </span>
        </a>
    </li>
    @endforeach
</ul>
@endif
