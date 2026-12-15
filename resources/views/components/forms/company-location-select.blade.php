{{--
    Company location: a Sindh district, or "Other city (outside Sindh)" with
    the city typed in (App\Support\CompanyLocation). Replaces the map picker.
    With a location already saved, the first option keeps it as it is.
--}}
@props(['company' => null])

@php
    $cities = \App\Support\JobLocation::options();
    $current = \App\Support\CompanyLocation::current($company);
    $selected = (string) old('district', '');
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <select name="district" id="company_district" aria-describedby="company-district-help"
            class="form-control @error('district') is-invalid @enderror" @required(! $current)>
            @if ($current)
                <option value="">{{ __('Keep current location') }}: {{ $current }}</option>
            @else
                <option value="" disabled @selected($selected === '')>{{ __('Select a city') }}</option>
            @endif
            @foreach ($cities as $id => $label)
                <option value="{{ $id }}" @selected($selected === $id)>{{ $label }}</option>
            @endforeach
            <option value="other" @selected($selected === 'other')>{{ __('Other city (outside Sindh)') }}</option>
        </select>
        <small id="company-district-help" class="d-block text-muted mt-1">
            {{ $current ? __('Choose a city only if the company has moved.') : __('The district in Sindh where the company is, or Other city.') }}
        </small>
        @error('district')
            <span class="invalid-feedback d-block" role="alert">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-md-6 mb-3" id="company-other-city" @if ($selected !== 'other') hidden @endif>
        <input type="text" name="other_city" id="company_other_city" maxlength="60"
            value="{{ old('other_city') }}" placeholder="{{ __('City name, e.g. Lahore') }}" aria-label="{{ __('City name') }}"
            class="form-control @error('other_city') is-invalid @enderror">
        @error('other_city')
            <span class="invalid-feedback d-block" role="alert">{{ $message }}</span>
        @enderror
    </div>
</div>
<script>
    (function () {
        var select = document.getElementById('company_district');
        var other = document.getElementById('company-other-city');
        if (!select || !other) return;
        select.addEventListener('change', function () {
            other.hidden = this.value !== 'other';
            if (!other.hidden) document.getElementById('company_other_city').focus();
        });
    })();
</script>
