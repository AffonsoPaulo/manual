@use('ServeraCloud\Manual\Support\ManualIcon')
@use('ServeraCloud\Manual\Support\ManualText')
<dialog class="manual-dialog manual-search-dialog" aria-label="{{ ManualText::get('search_label') }}" data-search-dialog>
    <div class="manual-search-field">
        {!! ManualIcon::svg('search') !!}
        <input type="text" placeholder="{{ ManualText::get('search_label') }}" aria-label="{{ ManualText::get('search_label') }}" role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="manual-search-results" autocomplete="off" spellcheck="false" data-manual-search>
        <button type="button" class="manual-icon-button" aria-label="{{ ManualText::get('search_close') }}" data-dialog-close>{!! ManualIcon::svg('x') !!}</button>
    </div>
    <div class="manual-search-results" data-manual-search-results>
        <div id="manual-search-results" role="listbox" aria-label="{{ ManualText::get('search_results') }}"></div>
    </div>
    <div class="manual-search-footer">
        <span class="manual-search-hint"><span class="manual-search-kbd"><kbd role="img" aria-label="{{ ManualText::get('key_up') }}">{!! ManualIcon::svg('arrow-up') !!}</kbd><kbd role="img" aria-label="{{ ManualText::get('key_down') }}">{!! ManualIcon::svg('arrow-down') !!}</kbd></span>{{ ManualText::get('search_navigate') }}</span>
        <span class="manual-search-hint"><kbd>Enter</kbd>{{ ManualText::get('search_open') }}</span>
        <span role="status" data-search-status></span>
        <label class="manual-search-scope" hidden><input type="checkbox" data-search-scope><span></span></label>
    </div>
</dialog>
