{{--
    A skilled labourer on /skilled-helper. The card opens the pop-up of the page (data-labour), "Hire" opens it at the phone number.
    Riders change and delete the labourers they registered; a candidate changes the own listing. No CNIC here: that is for the admin only.
--}}
@props(['labor'])
@php
    $viewer = auth()->user();
    $mine = $viewer && $labor->user_id == $viewer->id;
    $rider = $viewer?->role === 'rider';
    $approved = $labor->status == 1;
@endphp

<article class="pcard pcard--worker reveal">
    <div class="pcard__cover"></div>
    @if ($mine)
        <div class="pcard__tools">
            <a class="btn btn-light btn-sm btn-icon" href="{{ $rider ? route('skilled-labour.edit', $labor->id) : route('candidate.skilled-labour.edit') }}" aria-label="{{ __('edit') }}: {{ $labor->name }}" title="{{ __('edit') }}"><i class="bi bi-pencil"></i></a>
            @if ($rider)
                <form action="{{ route('skilled-labour.destroy', $labor->id) }}" method="POST" data-confirm="{{ __('Are you sure you want to delete this labor?') }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger btn-sm btn-icon" type="submit" aria-label="{{ __('delete') }}: {{ $labor->name }}" title="{{ __('delete') }}"><i class="bi bi-trash"></i></button>
                </form>
            @endif
        </div>
    @endif
    <div class="pcard__avatar">@if ($labor->image)<img src="{{ asset($labor->image) }}" alt="{{ $labor->name }}" loading="lazy">@else<x-iw.initials :name="$labor->name" />@endif</div>
    <h3 class="pcard__name"><a href="{{ route('skilled-labour.show', $labor->id) }}" aria-haspopup="dialog" data-labour>{{ $labor->name }}</a></h3>
    <p class="pcard__role">{{ $labor->profession?->name }}</p>
    <div class="pcard__state">
        @if ($approved)<span class="badge badge-green"><i class="bi bi-patch-check-fill"></i>{{ __('Approved') }}</span>@else<span class="badge badge-warning"><i class="bi bi-hourglass-split"></i>{{ __('Pending') }}</span>@endif
    </div>
    <dl class="jcard__info pcard__info">
        <div><dt><i class="bi bi-cash-stack"></i>{{ __('Wage per day') }}</dt><dd>{{ $labor->vage_per_day ?: '—' }}</dd></div>
        <div><dt><i class="bi bi-geo-alt"></i>{{ __('city') }}</dt><dd title="{{ $labor->work_location }}">{{ $labor->work_location ?: '—' }}</dd></div>
    </dl>
    <div class="pcard__foot">
        <span class="btn btn-outline btn-sm">{{ __('view_profile') }}</span>
        <a class="btn btn-primary btn-sm pcard__cta" href="{{ route('skilled-labour.show', $labor->id) }}" aria-haspopup="dialog" data-labour="hire"><i class="bi bi-telephone"></i>{{ __('Hire') }}</a>
    </div>
</article>
