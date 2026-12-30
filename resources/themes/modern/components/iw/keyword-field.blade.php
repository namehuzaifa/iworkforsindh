{{-- "Job title, keyword" inside a .search-bar, with matching job titles while typing. --}}
<label class="search-bar__field">
    <span class="sr-only">{{ __('job_title_keyword') }}</span>
    <i class="bi bi-search"></i>
    <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="{{ __('job_title_keyword') }}" autocomplete="off" data-suggest="{{ route('website.job.autocomplete') }}">
    <span class="suggest" hidden></span>
</label>
