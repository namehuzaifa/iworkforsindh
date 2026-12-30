{{-- Label + control (slot) + help + the validation error of $name. --}}
@props(['name' => null, 'label' => null, 'required' => false, 'help' => null, 'for' => null])

<div {{ $attributes->class(['field']) }}>
    @if ($label)<label class="label" for="{{ $for ?? $name }}">{{ $label }}@if ($required) <span class="req">*</span>@endif</label>@endif
    {{ $slot }}
    @if ($help)<span class="help">{{ $help }}</span>@endif
    @if ($name) @error($name)<span class="field__error" role="alert">{{ $message }}</span>@enderror @endif
</div>
