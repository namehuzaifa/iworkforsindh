{{--
    Pages that still use the classic markup (long forms, editors, chat…):
    the classic CSS and scripts, inside the header, footer and side menu of
    the new design. legacy.css gives the classic markup the new look.
--}}
<!DOCTYPE html>
<html lang="en">

<head>
    @include('frontend.partials.head')
    @include('frontend.partials.styles')
    @yield('css')
    @include('frontend.partials.legacy-styles')
    {!! $setting->header_script !!}
</head>

<body dir="{{ langDirection() }}" class="iw-legacy-page">
    <input type="hidden" value="{{ current_country_code() }}" id="current_country_code">
    <input type="hidden" id="auth_user" value="{{ auth()->check() ? 1 : 0 }}">
    <input type="hidden" id="auth_user_id" value="{{ auth()->check() ? auth()->id() : 0 }}">

    <div class="iw iw-chrome">
        <x-iw.app-mode-alert />
        @include('frontend.partials.header')
    </div>

    <main id="main" class="iw-legacy">
        @yield('main')
    </main>

    <div class="iw iw-chrome">
        @include('frontend.partials.footer')
    </div>

    @include('frontend.partials.scripts')
    <script src="{{ iw_asset('js/theme.js') }}"></script>
    @include('frontend.partials.body-end')
</body>

</html>
