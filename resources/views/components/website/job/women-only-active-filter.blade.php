@if (in_array(request('is_women_only'), [0, 1, '0', '1'], true))
    <span class="tw-py-1 tw-pl-3 tw-pr-[28px] tw-bg-[#E7F0FA] tw-text-sm tw-text-[#474C54] tw-relative tw-rounded-[30px]">
        {{ in_array(request('is_women_only'), [1, '1'], true) ? __('Women only') : __('Open to everyone') }}
        <button type="button"
            class="tw-absolute tw-right-[5px] tw-top-[3px] tw-p-0 tw-border-0 tw-bg-transparent"
            aria-label="{{ __('Remove women only filter') }}"
            onclick="this.form.elements.namedItem('is_women_only').checked = false; this.form.requestSubmit();">
            <x-svg.tw-close-icon />
        </button>
    </span>
@endif
