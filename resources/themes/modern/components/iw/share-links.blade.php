{{-- Share the page that is open. --}}
@props(['title' => null])
@php $here = url()->current(); @endphp

<div class="card">
    <h2 class="card-title tag-title">{{ $title ?? __('share_this_profile') }}</h2>
    <div class="share">
        @foreach ([['facebook', 'bi-facebook', 'Facebook'], ['whatsapp', 'bi-whatsapp', 'WhatsApp'], ['twitter', 'bi-twitter-x', 'X'], ['linkedin', 'bi-linkedin', 'LinkedIn'], ['pinterest', 'bi-pinterest', 'Pinterest']] as [$site, $icon, $label])
            <a href="{{ socialMediaShareLinks($here, $site) }}" target="_blank" rel="noopener" aria-label="{{ __('Share on') }} {{ $label }}"><i class="bi {{ $icon }}"></i></a>
        @endforeach
    </div>
</div>
