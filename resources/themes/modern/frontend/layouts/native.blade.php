{{-- Pages written for the new design. They do not load the classic CSS at all. --}}
<!DOCTYPE html>
<html lang="en">

<head>
    @include('frontend.partials.head')
    @include('frontend.partials.native-styles')
    @yield('css')
    {!! $setting->header_script !!}
</head>

<body dir="{{ langDirection() }}" class="@yield('body-class')">
    <input type="hidden" value="{{ current_country_code() }}" id="current_country_code">
    <input type="hidden" id="auth_user" value="{{ auth()->check() ? 1 : 0 }}">
    <input type="hidden" id="auth_user_id" value="{{ auth()->check() ? auth()->id() : 0 }}">

    <div class="iw">
        <x-iw.app-mode-alert />
        @include('frontend.partials.header')

        <main id="main">
            @yield('main')
        </main>

        @include('frontend.partials.footer')
    </div>

    @include('frontend.partials.native-scripts')
    @include('frontend.partials.body-end')
</body>

</html>
