{{-- The options of a candidate's marital status; "Select" while there is none, so nobody is saved as married by default. --}}
@props(['selected' => null])

@php
    $statuses = \App\Services\Candidate\SkilledLabourListingService::MARITAL_STATUSES;
    $selected = strtolower((string) $selected);
@endphp

<option value="" @selected(! isset($statuses[$selected]))>{{ __('Select') }}</option>
@foreach ($statuses as $value => $label)
    <option value="{{ $value }}" @selected($selected === $value)>{{ __($label) }}</option>
@endforeach
