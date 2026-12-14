<div class="tw-p-5" role="group" aria-labelledby="women-only-jobs-heading">
    <h2 id="women-only-jobs-heading" class="tw-text-sm tw-text-[#0A65CC] tw-mb-2 tw-font-medium">
        {{ __('Jobs for Women') }}
    </h2>
    <div class="tw-flex tw-gap-2 tw-items-center tw-py-2">
        <input type="radio" id="women-only-filter" class="tw-scale-125"
            name="is_women_only" value="1"
            @checked(in_array(request('is_women_only'), [1, '1'], true))>
        <label for="women-only-filter" class="tw-text-sm tw-text-[#18191C] tw-mt-[2px]">
            {{ __('Women only') }}
        </label>
    </div>
</div>
