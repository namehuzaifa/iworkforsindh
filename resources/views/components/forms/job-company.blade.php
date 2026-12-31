{{--
    Who a job in the admin panel is for: a company with an account, or only a
    company name when the box is ticked. One of the two is shown at a time; the
    other is disabled, so it is not sent but keeps its value if the box is
    changed back.
--}}
@props(['companies', 'job' => null])

@php
    $justName = session()->hasOldInput() ? (bool) old('is_just_name') : $job && ! $job->company_id;
    $companyId = old('company_id', $job?->company_id);
@endphp

<div class="row">
    <div class="col-sm-12 form-group {{ $justName ? 'd-none' : '' }}" id="company-input-select">
        <x-forms.label name="company" for="company_id" :required="true" />
        <select name="company_id" id="company_id"
            class="form-control select2bs4 @error('company_id') is-invalid @enderror" style="width: 100%"
            @disabled($justName) required>
            <option value="">{{ __('Choose a company') }}</option>
            @foreach ($companies as $company)
                <option value="{{ $company->id }}" @selected($companyId == $company->id)>{{ $company->user->name }}</option>
            @endforeach
        </select>
        @error('company_id')
            <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
        @enderror
    </div>
    <div class="col-sm-12 form-group {{ $justName ? '' : 'd-none' }}" id="company_name_container">
        <x-forms.label name="company_name" for="company_name" :required="true" />
        <input id="company_name" type="text" name="company_name" placeholder="{{ __('company_name') }}"
            class="form-control @error('company_name') is-invalid @enderror"
            value="{{ old('company_name', $job?->company_name) }}" @disabled(! $justName) required>
        @error('company_name')
            <span class="invalid-feedback d-block" role="alert"><strong>{{ $message }}</strong></span>
        @enderror
    </div>
    <div class="col-sm-12 form-group">
        <div class="icheck-success d-inline">
            <input value="1" name="is_just_name" type="checkbox" id="just_name" @checked($justName)>
            <label for="just_name" class="font-weight-normal">{{ __('create_a_job_without_comapany_account') }}</label>
        </div>
    </div>
</div>
<script>
    (function() {
        const justName = document.getElementById('just_name');

        function showChosen() {
            [['company-input-select', 'company_id', ! justName.checked],
             ['company_name_container', 'company_name', justName.checked]].forEach(function([part, field, shown]) {
                document.getElementById(part).classList.toggle('d-none', ! shown);
                document.getElementById(field).disabled = ! shown;
            });
        }

        justName.addEventListener('change', showChosen);
        // The browser may bring back the tick when the page is reloaded.
        window.addEventListener('pageshow', showChosen);
    })();
</script>
