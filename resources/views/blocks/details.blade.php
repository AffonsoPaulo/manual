@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
<details class="manual-details">
    <summary>{{ $options['title'] ?? ManualText::get('details') }}{!! ManualIcon::svg('chevron-down') !!}</summary>
    <div class="manual-details-content">
        {{ $content }}
    </div>
</details>
