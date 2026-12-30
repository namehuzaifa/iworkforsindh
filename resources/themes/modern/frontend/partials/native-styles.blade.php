<link rel="icon" type="image/png" href="{{ asset($setting->favicon_image) }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="{{ iw_asset('css/bootstrap-icons.css') }}">
<link rel="stylesheet" href="{{ asset('backend/plugins/toastr/toastr.min.css') }}">
@stack('frontend_links')
@yield('frontend_links')
<link rel="stylesheet" href="{{ iw_asset('css/theme.css') }}">
@include('frontend.partials.brand-colour')
@include('frontend.partials.pwa-head')
@include('frontend.partials.busy-controls')
