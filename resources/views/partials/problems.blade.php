@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
{{-- Only filled while app.debug is on. --}}
@if ($problems !== [])
<details class="manual-problems">
    <summary>{!! ManualIcon::svg('triangle-alert') !!}<span>{{ ManualText::choice('problems', count($problems)) }}</span>{!! ManualIcon::svg('chevron-down') !!}</summary>
    <ul>
        @foreach ($problems as $problem)
        <li><code>{{ $problem->relativePath }}</code> {{ $problem->message }}</li>
        @endforeach
    </ul>
</details>
@endif
