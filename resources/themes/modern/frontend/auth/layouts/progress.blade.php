{{-- Company profile setup: the classic layout with the look of the new design --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="">
    <title>{{ __('setup_progress') }}</title>
    <link rel="stylesheet" href="{{ asset('frontend') }}/assets/css/bootstrap-datepicker.min.css">
    @include('frontend.partials.styles')
    @yield('css')
    @include('frontend.partials.legacy-styles')
</head>

<body class="iw-legacy-page iw-setup" dir="{{ langDirection() }}">

    <div class="iw iw-chrome"><div class="ajrak-ribbon" aria-hidden="true"></div></div>
    <div class="iw-legacy">
        @yield('content')
    </div>
    <div class="rt-mobile-menu-overlay"></div><!-- /.rt-mobile-menu-overlay -->

    <!-- PWA Button Start -->
    <button class="pwa-install-btn bg-white position-fixed d-none" id="installApp">
        <img src="{{ asset('pwa-btn.png') }}" alt="Install App">
    </button>
    <!-- PWA Button End -->

    <!-- scripts -->
    @include('frontend.partials.scripts')
    <script src="{{ asset('frontend/assets/js/bootstrap-datepicker.min.js') }}"></script>
    @yield('script')

</body>

</html>
