{{-- The sign-in and password pages of the admin panel. --}}
@php
    $primaryColor = session('primaryColor') ?: $setting->frontend_primary_color;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>@yield('title', __('sign_in')) | {{ config('app.name') }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="{{ asset('backend') }}/plugins/fontawesome-free/css/all.min.css">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $setting->favicon_image_url }}">
    @vite('resources/backend/app.css')
    @if ($setting->pwa_enable)
        <meta name="theme-color" content="{{ $primaryColor }}"/>
        <link rel="apple-touch-icon" href="{{ $setting->favicon_image_url }}">
        <link rel="manifest" href="{{ asset('/manifest.json') }}">
    @endif
    <style>
        :root {
            --sidebar-bg-color: {{ $setting->sidebar_color }};
            --sidebar-txt-color: {{ $setting->sidebar_txt_color }};
            --main-color: {{ $setting->main_color }};
            --primary-500: {{ $primaryColor }} !important;
        }
    </style>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('themes/modern/css/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/css/admin-ui.css') }}?v={{ @filemtime(public_path('backend/css/admin-ui.css')) }}">
    @yield('backend_auth_link')
</head>

<body class="admin-ui admin-sign">
    <main class="sign">
        <a href="{{ route('admin.login') }}" class="sign__logo">
            <img src="{{ asset('themes/modern/images/logo-wordmark.png') }}" alt="{{ config('app.name') }}" width="234" height="26">
        </a>
        @yield('content')
    </main>
    <a class="sign__back" href="{{ url('/') }}"><i class="bi bi-arrow-left"></i> {{ __('Back to the website') }}</a>

    <button class="pwa-install-btn bg-white position-fixed d-none" id="installApp">
        <img src="{{ asset('pwa-btn.png') }}" alt="Install App">
    </button>

    <script src="{{ asset('backend/plugins/jquery/jquery.min.js') }}"></script>
    <script>
        // show or hide what is typed in a password box
        $('[data-show-password]').on('click', function () {
            var box = $(this).closest('.sign__password').find('input')[0], hidden = box.type === 'password';
            box.type = hidden ? 'text' : 'password';
            $(this).attr('aria-pressed', hidden).find('.bi').toggleClass('bi-eye bi-eye-slash');
        });
    </script>
    @yield('backend_auth_script')
    @include('backend.layouts.partials.pwa')
</body>

</html>
