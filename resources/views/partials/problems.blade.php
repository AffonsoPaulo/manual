@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
@use('ServeraCloud\Manual\Support\PageProblem')
{{-- Only filled while app.debug is on. --}}
@if ($problems !== [])
<details class="manual-problems">
    <summary>{!! ManualIcon::svg('triangle-alert') !!}<span>{{ ManualText::choice('problems', count($problems)) }}</span>{!! ManualIcon::svg('chevron-down') !!}</summary>
    <ul>
        @foreach ($problems as $problem)
        <li class="manual-problem manual-problem-error">{!! ManualIcon::svg('circle-x') !!}<p>{{ $problem->message }}</p><code class="manual-problem-place">{{ $problem->relativePath }}</code></li>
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
        @foreach (PageProblem::all($warnings, ($document ?? null)?->relativePath ?? '') as $problem)
        <li class="manual-problem">{!! ManualIcon::svg('triangle-alert') !!}<p>{{ $problem->text }}@if ($problem->solution !== null)<span>{{ $problem->solution }}</span>@endif</p><code class="manual-problem-place">{{ $problem->place }}</code></li>
        @endforeach
    </ul>
</details>
@endif
