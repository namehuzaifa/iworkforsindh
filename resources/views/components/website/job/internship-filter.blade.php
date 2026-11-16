<div class="tw-p-5" role="group" aria-labelledby="internship-jobs-heading">
    <h2 id="internship-jobs-heading" class="tw-text-sm tw-text-[#0A65CC] tw-mb-2 tw-font-medium">
        {{ __('Internship Jobs') }}
    </h2>
    <div class="tw-flex tw-gap-2 tw-items-center tw-py-2">
        <input type="radio" id="internship-filter" class="tw-scale-125"
            name="is_internship" value="1"
            @checked(in_array(request('is_internship'), [1, '1'], true))>
        <label for="internship-filter" class="tw-text-sm tw-text-[#18191C] tw-mt-[2px]">
            {{ __('Internships only') }}
        </label>
    </div>
</div>
