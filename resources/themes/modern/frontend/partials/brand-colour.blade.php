{{-- The design is drawn for #0A65CC. Another colour from Settings > Theme replaces every blue. --}}
@php
    $iwPrimary = session('primaryColor') ?: $setting->frontend_primary_color;
@endphp
@if ($iwPrimary && strcasecmp($iwPrimary, '#0A65CC') !== 0)
    <style>
        :root {
            --primary-50: {{ adjustBrightness($iwPrimary, 0.93) }} !important;
            --primary-100: {{ adjustBrightness($iwPrimary, 0.88) }} !important;
            --primary-200: {{ adjustBrightness($iwPrimary, 0.75) }} !important;
            --primary-300: {{ adjustBrightness($iwPrimary, 0.5) }} !important;
            --primary-500: {{ $iwPrimary }} !important;
            --primary-600: {{ adjustBrightness($iwPrimary, -0.2) }} !important;
            --primary-700: {{ adjustBrightness($iwPrimary, -0.4) }} !important;
            --primary-900: {{ adjustBrightness($iwPrimary, -0.6) }} !important;
        }
    </style>
@endif
