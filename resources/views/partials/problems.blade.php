@use('ServeraCloud\Manual\Support\EditorLink')
@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
@use('ServeraCloud\Manual\Support\PageProblem')
{{-- Only filled while app.debug is on. --}}
@if ($problems !== [])
<details class="manual-problems">
    <summary>{!! ManualIcon::svg('triangle-alert') !!}<span>{{ ManualText::choice('problems', count($problems)) }}</span>{!! ManualIcon::svg('chevron-down') !!}</summary>
    <ul>
        @foreach ($problems as $problem)
        <li class="manual-problem"><p>{{ $problem->message }}</p>@include('manual::partials.problem-place', ['place' => $problem->relativePath, 'url' => EditorLink::to($problem->relativePath)])</li>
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
        @foreach (PageProblem::all($warnings, $document ?? null) as $problem)
        <li class="manual-problem"><p>{{ $problem->text }}@if ($problem->solution !== null) <span>{{ $problem->solution }}</span>@endif</p>@include('manual::partials.problem-place', ['place' => $problem->place, 'url' => $problem->url])</li>
        @endforeach
    </ul>
</details>
@endif
