{{-- The optional tags, benefits and skills of a job in the admin panel: pick from the list or type a new one. --}}
@props(['name', 'options', 'job' => null])

@php
    $chosen = session()->hasOldInput() ? (array) old($name) : ($job ? $job->$name->pluck('id')->all() : []);
    $typed = array_diff(array_map('strval', $chosen), $options->pluck('id')->map(fn ($id) => (string) $id)->all());
@endphp

<div class="col-md-12 mb-2">
    <x-forms.label :name="$name" :for="$name" :required="false" />
    {{-- Sent when nothing is chosen, so an edit can also empty the list. --}}
    <input type="hidden" name="{{ $name }}" value="">
    <select name="{{ $name }}[]" id="{{ $name }}" class="form-control" multiple>
        @foreach ($options as $option)
            <option value="{{ $option->id }}" @selected(in_array($option->id, $chosen))>{{ $option->name }}</option>
        @endforeach
        @foreach ($typed as $new)
            <option value="{{ $new }}" selected>{{ $new }}</option>
        @endforeach
    </select>
</div>
