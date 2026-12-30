{{-- Password input with the button that shows what was typed --}}
@props(['name' => 'password', 'autocomplete' => 'new-password'])

<div class="pw">
    <input {{ $attributes->class(['input', 'is-invalid' => $errors->has($name)])->merge(['type' => 'password', 'id' => $name, 'name' => $name, 'autocomplete' => $autocomplete]) }} required>
    <button type="button" data-pw-toggle aria-label="{{ __('Show password') }}"><i class="bi bi-eye"></i></button>
</div>
