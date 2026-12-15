{{--
    Sindh city dropdown for the job forms (replaces the map picker), with
    "All over Sindh" first for jobs with positions across the province.
    Create: a city is required. Edit ($job given): the first option keeps the
    job's current location untouched; picking a city replaces it.
--}}
@props(['job' => null])

@php
    $cities = \App\Support\JobLocation::jobOptions();
    $selected = (string) old('job_city', '');
    $current = $job ? ($job->exact_location ?: $job->full_address) : null;
@endphp

<select name="job_city" id="job_city" aria-describedby="job-city-help"
    class="form-control @error('job_city') is-invalid @enderror" @required(! $job)>
    @if ($job)
        <option value="">{{ __('Keep current location') }}{{ $current ? ': ' . $current : '' }}</option>
    @else
        <option value="" disabled @selected($selected === '')>{{ __('Select a city') }}</option>
    @endif
    @foreach ($cities as $id => $label)
        <option value="{{ $id }}" @selected($selected === $id)>{{ $label }}</option>
    @endforeach
</select>
<small id="job-city-help" class="d-block text-muted mt-1">
    {{ $job ? __('Choose a city only if you want to change where this job is.') : __('Pick the city in Sindh, or All over Sindh if the job has positions across the province.') }}
</small>
@error('job_city')
    <span class="invalid-feedback d-block" role="alert">{{ $message }}</span>
@enderror
