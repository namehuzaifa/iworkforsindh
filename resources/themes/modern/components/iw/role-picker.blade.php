{{-- Radio buttons "role" of the sign-up forms. The link to the page may name one (?role=company). --}}
@props(['roles' => ['candidate', 'company', 'counselor']])

@php
    $icons = ['candidate' => ['bi-person', __('candidate')], 'company' => ['bi-building', __('employer')], 'counselor' => ['bi-chat-square-heart', __('Counselor')]];
    $picked = old('role', request('role'));
    $picked = in_array($picked, $roles, true) ? $picked : 'candidate';
@endphp

<div class="field">
    <span class="label" id="role-label">{{ Str::ucfirst(Str::lower(__('create_account_as_a'))) }}</span>
    <div class="role-picker {{ count($roles) === 2 ? 'role-picker--2' : 'mb-0' }}" role="radiogroup" aria-labelledby="role-label">
        @foreach ($roles as $role)
            <label><input type="radio" name="role" value="{{ $role }}" @checked($picked === $role)><span><i class="bi {{ $icons[$role][0] }}"></i>{{ $icons[$role][1] }}</span></label>
        @endforeach
    </div>
    @error('role')<span class="field__error" role="alert">{{ $message }}</span>@enderror
</div>
