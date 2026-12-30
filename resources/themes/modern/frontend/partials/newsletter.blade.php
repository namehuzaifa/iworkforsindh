<section class="section--sm">
    <div class="container">
        <div class="newsletter reveal">
            <div>
                <h2>{{ __('New things will always update regularly') }}</h2>
                <p>{{ __('Subscribe to get the latest jobs and opportunities in your inbox.') }}</p>
            </div>
            <div>
                <form action="{{ route('newsletter.subscribe') }}" method="POST" data-busy-submit>
                    @csrf
                    <label class="sr-only" for="newsletterEmail">{{ __('email_address') }}</label>
                    <input id="newsletterEmail" type="email" name="email" value="{{ old('email') }}" placeholder="{{ __('enter_email_here') }}" required>
                    <button class="btn btn-primary" type="submit">{{ __('subscribe') }}</button>
                </form>
                @error('email')<span class="field__error" role="alert">{{ $message }}</span>@enderror
            </div>
        </div>
    </div>
</section>
