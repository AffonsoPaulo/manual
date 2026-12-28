@use('AffonsoPaulo\Manual\Support\ManualIcon')
@php($icons = ['note' => 'info', 'tip' => 'lightbulb', 'important' => 'message-square-warning', 'warning' => 'triangle-alert', 'caution' => 'octagon-alert'])
<div class="manual-callout manual-callout-{{ $name }}" role="note">
    <p class="manual-callout-title">{!! ManualIcon::svg($icons[$name] ?? 'info') !!}{{ $title }}</p>
    {{ $content }}
</div>
