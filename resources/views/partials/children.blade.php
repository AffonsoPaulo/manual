<ul class="manual-children">
    @foreach ($children as $child)
    <li>
        <a href="{{ $child['url'] }}">
            <strong>{{ $child['title'] }}</strong>
            @if ($child['description'] !== null)
            <span>{{ $child['description'] }}</span>
            @endif
        </a>
    </li>
    @endforeach
</ul>
