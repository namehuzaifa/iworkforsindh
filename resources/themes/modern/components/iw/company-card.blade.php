@props(['company'])

<a class="card card-hover company-card reveal" href="{{ route('website.employe.details', $company->user->username) }}">
    <div class="company-card__head">
        @if ($company->logo)
            <div class="avatar"><img src="{{ $company->logo_url }}" alt="" loading="lazy"></div>
        @else
            <span class="initials"><x-iw.initials :name="$company->user->name" /></span>
        @endif
        <div>
            <h3>{{ $company->user->name }}</h3>
            @if ($company->industry?->name)<span class="company-card__loc"><i class="bi bi-briefcase"></i>{{ $company->industry->name }}</span>@endif
            @if ($company->country)<span class="company-card__loc"><i class="bi bi-geo-alt"></i>{{ $company->country }}</span>@endif
        </div>
    </div>
    <div class="company-card__foot">
        <span><strong>{{ $company->jobs_count ?? 0 }}</strong> {{ __('open_position') }}</span>
        <span class="link-arrow">{{ __('View Profile') }} <i class="bi bi-arrow-right"></i></span>
    </div>
</a>
