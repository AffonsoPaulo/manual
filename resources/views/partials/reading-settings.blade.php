@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
@if ($assetsEnabled)
<details class="manual-menu manual-settings" data-manual-menu data-reading-settings hidden>
    <summary class="manual-icon-button" aria-label="{{ ManualText::get('settings') }}" title="{{ ManualText::get('settings') }}">{!! ManualIcon::svg('settings') !!}</summary>
    <form class="manual-menu-panel">
        <fieldset>
            <legend>{{ ManualText::get('text_size') }}</legend>
            <div class="manual-segmented">
                @foreach (['small', 'medium', 'large'] as $size)
                <label><input type="radio" name="size" value="{{ $size }}" data-reader-size>{{ ManualText::get('text_size_' . $size) }}</label>
                @endforeach
            </div>
        </fieldset>
        <fieldset class="manual-settings-width">
            <legend>{{ ManualText::get('page_width') }}</legend>
            <div class="manual-segmented">
                @foreach (['wide', 'centered'] as $width)
                <label><input type="radio" name="width" value="{{ $width }}" data-reader-width>{{ ManualText::get('page_width_' . $width) }}</label>
                @endforeach
            </div>
        </fieldset>
        <button type="button" class="manual-settings-shortcuts" data-shortcuts-open>{!! ManualIcon::svg('keyboard') !!}<span>{{ ManualText::get('shortcuts') }}</span><kbd>?</kbd></button>
    </form>
</details>
@endif
