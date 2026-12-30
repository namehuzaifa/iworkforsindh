{{-- "Enter location" inside a .search-bar, with suggestions from the map service of the admin settings. The form also sends lat and long. --}}
@php $map = $setting->default_map; @endphp

<label class="search-bar__field fromGroup">
    <span class="sr-only">{{ __('enter_location') }}</span>
    <i class="bi bi-geo-alt"></i>
    @if ($map == 'map-box')
        <input type="hidden" name="location" id="insertlocation" value="{{ request('location') }}">
        <span id="geocoder"></span>
    @else
        <input type="text" id="{{ $map == 'google-map' ? 'searchInput' : 'leaflet_search' }}" name="location" value="{{ request('location') }}" placeholder="{{ __('enter_location') }}" autocomplete="off">
        @if ($map == 'google-map')<span id="google-map" hidden></span>@endif
    @endif
</label>
<input type="hidden" name="lat" id="lat" class="leaf_lat" value="{{ request('lat') }}">
<input type="hidden" name="long" id="long" class="leaf_lon" value="{{ request('long') }}">

@once
    @push('frontend_links')
        @if ($map == 'leaflet') <x-map.leaflet.autocomplete_links />
        @elseif ($map == 'map-box')
            <link rel="stylesheet" href="{{ asset('frontend/plugins/mapbox/mapbox-gl.css') }}">
            <link rel="stylesheet" href="{{ asset('frontend/plugins/mapbox/style.css') }}">
        @endif
    @endpush
    @push('frontend_scripts') @include('frontend.partials.location-search-scripts') @endpush
@endonce
