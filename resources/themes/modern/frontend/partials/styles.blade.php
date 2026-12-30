{{-- The classic styles partial, minus its colour block: brand-colour.blade.php does that in the new design. --}}
<link rel="icon" type="image/png" href="{{ asset($setting->favicon_image) }}">

<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="preload"
    as="style">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
@stack('frontend_links')
@yield('frontend_links')
@vite(['resources/frontend/sass/app.scss', 'resources/frontend/app.css'])

@include('frontend.partials.ui-fixes')

@if (config('app.demo_mode'))
    <!--only for our live site -->
    <link rel="stylesheet" href="{{ asset('frontend/assets/css/free-guide.css') }}">
@endif

@php
    $sessionPrimaryColor = session('primaryColor');
    $primaryColor = $sessionPrimaryColor ? $sessionPrimaryColor : $setting->frontend_primary_color;
@endphp

<!-- PWA Meta Theme color and link Start  -->
@if ($setting->pwa_enable)
    <meta name="theme-color" content="{{ $primaryColor }}" />
    <link rel="apple-touch-icon" href="{{ $setting->favicon_image_url }}">
    <link rel="manifest" href="{{ asset('/manifest.json') }}">
@endif
<!-- PWA Meta Theme color and link End -->
