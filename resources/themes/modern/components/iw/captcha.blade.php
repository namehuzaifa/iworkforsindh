{{-- "I am not a robot", when it is switched on in the settings --}}
@if (config('captcha.active'))
    <div class="field captcha">
        {!! NoCaptcha::display() !!}
        @error('g-recaptcha-response')<span class="field__error" role="alert">{{ $message }}</span>@enderror
    </div>
    @pushOnce('frontend_scripts')
        <script defer src="https://www.google.com/recaptcha/api.js"></script>
    @endPushOnce
@endif
