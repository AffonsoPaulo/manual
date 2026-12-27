@use('ServeraCloud\Manual\Support\ManualText')
{{-- Only filled while app.debug is on. --}}
@if ($problems !== [])
<details class="manual-problems">
    <summary>{{ ManualText::choice('problems', count($problems)) }}</summary>
    <ul>
        @foreach ($problems as $problem)
        <li><code>{{ $problem->relativePath }}</code> {{ $problem->message }}</li>
        @endforeach
    </ul>
</details>
@endif
