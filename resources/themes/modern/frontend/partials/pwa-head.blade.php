@if ($setting->pwa_enable)
    <meta name="theme-color" content="{{ session('primaryColor') ?: $setting->frontend_primary_color }}" />
    <link rel="apple-touch-icon" href="{{ $setting->favicon_image_url }}">
    <link rel="manifest" href="{{ asset('/manifest.json') }}">
@endif
