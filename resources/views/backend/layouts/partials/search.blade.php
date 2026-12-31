{{-- The search of the whole panel (Ctrl K). Results: Admin\AdminSearchController --}}
<div class="ui-search" id="ui-search" hidden data-url="{{ route('admin.search') }}"
    data-none="{{ __('Nothing found for') }}" data-error="{{ __('The search did not work. Please try again.') }}">
    <div class="ui-search__box" role="dialog" aria-modal="true" aria-label="{{ __('Search') }}">
        <div class="ui-search__field">
            <i class="bi bi-search"></i>
            <input type="search" autocomplete="off" spellcheck="false" placeholder="{{ __('Page, name, email, CNIC, mobile or job title') }}" aria-label="{{ __('Search') }}">
            <button type="button" data-search-close aria-label="{{ __('Close') }}">Esc</button>
        </div>
        <div class="ui-search__results" aria-live="polite">
            <p class="ui-search__hint">{{ __('Write at least two letters. Move with the arrow keys and press Enter to open.') }}</p>
        </div>
    </div>
</div>
