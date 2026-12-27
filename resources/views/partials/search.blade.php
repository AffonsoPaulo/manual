@use('ServeraCloud\Manual\Support\ManualText')
<div class="manual-search-wrap" data-search-wrap>
    <svg class="manual-search-icon" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
        <circle cx="7" cy="7" r="4.75" stroke="currentColor" stroke-width="1.5"/>
        <path d="M10.6 10.6 14 14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
    </svg>
    <input
        class="manual-search"
        type="search"
        placeholder="{{ ManualText::get('search_placeholder') }}"
        aria-label="{{ ManualText::get('search_label') }}"
        role="combobox"
        aria-autocomplete="list"
        aria-expanded="false"
        aria-controls="manual-search-results"
        aria-keyshortcuts="Control+K Meta+K"
        autocomplete="off"
        spellcheck="false"
        data-manual-search>
    <kbd class="manual-search-kbd" aria-hidden="true" data-search-shortcut>Ctrl K</kbd>
    <div class="manual-search-panel" data-search-panel hidden>
        <p class="manual-search-status" role="status" data-search-status></p>
        <div id="manual-search-results" class="manual-search-results" role="listbox" aria-label="{{ ManualText::get('search_results') }}" data-manual-search-results></div>
    </div>
</div>
