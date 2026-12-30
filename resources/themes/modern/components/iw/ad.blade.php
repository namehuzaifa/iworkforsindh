{{-- An advertisement from Admin > Advertisements. page: the switch (home_page_ad, job_page_ad…); code: the place. --}}
@props(['page' => null, 'code'])

@if ((! $page || advertisement_status($page)) && advertisementCode($code))
    <div class="container ad-slot">{!! advertisementCode($code) !!}</div>
@endif
