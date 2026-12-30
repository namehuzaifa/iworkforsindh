{{--
    Radio buttons "role" of the sign-up forms. The link to the page may name one (?role=company).
    Counselors do not sign up here: the admin adds or invites them.
--}}
@php
    $roles = ['candidate' => ['bi-person', __('candidate')], 'company' => ['bi-building', __('employer')]];
    $picked = old('role', request('role'));
    $picked = is_string($picked) && isset($roles[$picked]) ? $picked : 'candidate';
@endphp

<div class="field">
    <span class="label" id="role-label">{{ Str::ucfirst(Str::lower(__('create_account_as_a'))) }}</span>
    <div class="role-picker" role="radiogroup" aria-labelledby="role-label">
        @foreach ($roles as $role => [$icon, $name])
            <label><input type="radio" name="role" value="{{ $role }}" @checked($picked === $role)><span><i class="bi {{ $icon }}"></i>{{ $name }}</span></label>
        @endforeach
    </div>
    @error('role')<span class="field__error" role="alert">{{ $message }}</span>@enderror
</div>
