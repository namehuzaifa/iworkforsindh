{{-- The next jobs of the listing. #get-id-page tells the script where to go on; it is removed from the page. --}}
@if (count($data))
    @php $grid = ($_COOKIE['iw_jobs_view'] ?? 'list') === 'grid'; @endphp
    @foreach ($data as $job)
        @if ($grid)<x-iw.job-card :job="$job" />@else<x-iw.job-row :job="$job" />@endif
    @endforeach
    <span id="get-id-page" data-page="1" data-id="{{ collect($data)->pluck('id')->filter()->last() ?? 0 }}" hidden></span>
@endif
