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
@if (config('app.debug') && ($document ?? null)?->draft)
<div class="manual-problems"><p>{!! ManualIcon::svg('pencil') !!}{{ ManualText::get('draft') }}</p></div>
@endif
@if (($warnings ?? []) !== [])
{{-- A few are read at once. A long list would push the page out of the screen. --}}
<details class="manual-problems" @if (count($warnings) <= 3) open @endif>
    <summary>{!! ManualIcon::svg('triangle-alert') !!}<span>{{ ManualText::choice('warnings', count($warnings)) }}</span>{!! ManualIcon::svg('chevron-down') !!}</summary>
    <ul>
        @foreach ($warnings as $warning)
        <li>{{ $warning }}</li>
        @endforeach
    </ul>
</details>
@endif
