@if (in_array(request('is_internship'), [0, 1, '0', '1'], true))
    <span class="tw-py-1 tw-pl-3 tw-pr-[28px] tw-bg-[#E7F0FA] tw-text-sm tw-text-[#474C54] tw-relative tw-rounded-[30px]">
        {{ in_array(request('is_internship'), [1, '1'], true) ? __('Internships only') : __('Regular jobs only') }}
        <button type="button"
            class="tw-absolute tw-right-[5px] tw-top-[3px] tw-p-0 tw-border-0 tw-bg-transparent"
            aria-label="{{ __('Remove opportunity type filter') }}"
            onclick="this.form.elements.namedItem('is_internship').checked = false; this.form.requestSubmit();">
            <x-svg.tw-close-icon />
        </button>
    </span>
@endif
