{{--
    Sindh city dropdown (same cities as the job forms) for a skilled labour's
    work location. The value saved is the city name. An older free-text
    location that is not in the list stays selectable, so editing a record
    does not lose it.
--}}
@props([
    'name' => 'work_location',
    'selected' => null,
    'placeholder' => null,
    'required' => true,
])

@php
    $cities = \App\Models\SkilledLabour::cities();
    $selected = (string) old($name, $selected ?? '');
@endphp

<select name="{{ $name }}" {{ $attributes->merge(['class' => 'form-control', 'id' => $name]) }} @required($required)>
    <option value="">{{ $placeholder ?? __('Select a city') }}</option>
    @if ($selected !== '' && ! in_array($selected, $cities, true))
        <option value="{{ $selected }}" selected>{{ $selected }}</option>
    @endif
    @foreach ($cities as $city)
        <option value="{{ $city }}" @selected($selected === $city)>{{ $city }}</option>
    @endforeach
</select>
