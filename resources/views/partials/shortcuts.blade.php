@use('AffonsoPaulo\Manual\Support\ManualIcon')
@use('AffonsoPaulo\Manual\Support\ManualText')
<dialog class="manual-dialog manual-shortcuts" aria-labelledby="manual-shortcuts-title" data-shortcuts>
    <div class="manual-dialog-head">
        <h2 id="manual-shortcuts-title">{{ ManualText::get('shortcuts') }}</h2>
        <button type="button" class="manual-icon-button" aria-label="{{ ManualText::get('close') }}" data-dialog-close>{!! ManualIcon::svg('x') !!}</button>
    </div>
    <dl>
        @if ($searchEndpoint)
        <dt>{{ ManualText::get('search') }}</dt>
        <dd>@include('manual::partials.search-keys')<em>{{ ManualText::get('or') }}</em><kbd>/</kbd></dd>
        @endif
        <dt>{{ ManualText::get('shortcut_pages') }}</dt>
        <dd><kbd role="img" aria-label="{{ ManualText::get('key_left') }}">{!! ManualIcon::svg('arrow-left') !!}</kbd><kbd role="img" aria-label="{{ ManualText::get('key_right') }}">{!! ManualIcon::svg('arrow-right') !!}</kbd></dd>
        <dt>{{ ManualText::get('shortcut_list') }}</dt>
        <dd><kbd>?</kbd></dd>
        <dt>{{ ManualText::get('close') }}</dt>
        <dd><kbd>Esc</kbd></dd>
    </dl>
    <label><input type="checkbox" data-single-keys checked>{{ ManualText::get('shortcut_single') }}</label>
</dialog>
