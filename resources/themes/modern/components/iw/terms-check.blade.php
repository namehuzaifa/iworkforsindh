{{-- "I've read and agree with the Terms of Service". Attributes (id, name…) go on the checkbox. --}}
<div class="field">
    <div class="check">
        <input {{ $attributes->merge(['type' => 'checkbox', 'value' => 1]) }} required>
        <span><label for="{{ $attributes->get('id') }}">{{ __('i_have_read_and_agree_with') }}</label>
            <a href="{{ url('terms-condition') }}" target="_blank">{{ __('terms_of_service') }}</a></span>
    </div>
    @if ($attributes->get('name'))@error($attributes->get('name'))<span class="field__error" role="alert">{{ $message }}</span>@enderror @endif
</div>
