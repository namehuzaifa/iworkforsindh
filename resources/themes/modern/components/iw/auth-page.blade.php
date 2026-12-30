{{-- Log in / sign up / password pages: a heading and the form (slot) --}}
@props(['title'])

<section class="auth">
    <div class="auth__card">
        <h1>{{ $title }}</h1>
        {{ $slot }}
    </div>
</section>
