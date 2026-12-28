{{-- Opens the file in the editor, or in "edit_url" when the application is not in this computer. --}}
@if ($url !== null)
<a class="manual-problem-place" href="{{ $url }}" title="{{ $place }}">{{ basename($place) }}</a>
@else
<code class="manual-problem-place" title="{{ $place }}">{{ basename($place) }}</code>
@endif
