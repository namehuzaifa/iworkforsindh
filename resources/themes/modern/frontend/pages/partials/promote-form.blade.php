{{-- Make a job featured or highlighted --}}
<form action="{{ route('company.job.promote', $jobCreated->id) }}" method="POST" class="card promote" data-busy-submit>
    @csrf
    <h2 class="card-title mb-0">{{ __('promote_job') }}: {{ $jobCreated->title }}</h2>
    <p class="text-muted">{{ Str::limit(trim(html_entity_decode(strip_tags($jobCreated->description))), 147) }}</p>
    <div class="promote__choices">
        @foreach ([
            ['featured', __('featured').' ('.__('on_the_top').')', 'always-on-top.png', $jobCreated->featured],
            ['highlight', __('highlight'), 'highlight-job.png', $jobCreated->highlight],
        ] as [$value, $label, $picture, $chosen])
            <label>
                <input type="radio" name="badge" value="{{ $value }}" @checked($chosen)>
                <span><img src="{{ asset('frontend/assets/images/all-img/'.$picture) }}" alt="">{{ $label }}</span>
            </label>
        @endforeach
    </div>
    <div class="form-actions">
        <a class="btn btn-ghost" href="{{ route('company.myjob') }}">{{ __('skip_now') }}</a>
        <button type="submit" class="btn btn-primary">{{ __('promote_job') }} <i class="bi bi-arrow-right"></i></button>
    </div>
</form>
