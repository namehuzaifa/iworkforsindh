{{--
    Log in / sign up pages: the form (slot) and, on a wide screen, the picture from
    Admin > CMS with the numbers of the website beside it.
--}}
@props(['title', 'image' => null, 'candidates' => null])

@php $picture = $image && is_file(public_path($image)) ? asset($image) : iw_asset('images/banners/login.webp'); @endphp

<section class="auth">
    <div class="auth__form">
        <div class="auth__card">
            <h1>{{ $title }}</h1>
            {{ $slot }}
        </div>
    </div>
    <div class="auth__visual">
        <img src="{{ $picture }}" alt="" loading="lazy">
        <div>
            <div class="eyebrow eyebrow--light">{{ config('app.name') }}</div>
            <h2>{{ number_format(openJobs()) }} {{ Str::lcfirst(__('open_jobs_waiting_for_you')) }}</h2>
            <p>{{ __('Government and private jobs, internships and career guidance — free for everyone in Sindh.') }}</p>
            <div class="auth__stats">
                <div><strong>{{ number_format(livejob()) }}</strong><span>{{ __('live_job') }}</span></div>
                <div><strong>{{ number_format(companies()) }}</strong><span>{{ __('Companies') }}</span></div>
                <div><strong>{{ number_format($candidates ?? candidate()) }}</strong><span>{{ __('candidates') }}</span></div>
            </div>
        </div>
    </div>
</section>
