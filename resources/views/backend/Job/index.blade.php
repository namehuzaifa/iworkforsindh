@extends('backend.layouts.app')
@section('title')
    {{ __('job_list') }}
@endsection
@section('content')
    @php
        $userr = auth()->user();
    @endphp
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex flex-wrap justify-content-between">
                        <h3 class="card-title line-height-36">{{ __('job_list') }}</h3>
                        <div class="d-flex flex-column flex-md-row">
                            <a href="{{ route('admin.job.edited.index') }}" class="btn mx-md-1 my-1 my-md-0 bg-secondary"><i
                                    class="fas fa-hourglass-start"></i>
                                {{ __('pending_edited_jobs') }}
                                <span class="badge badge-info right">
                                    {{ $edited_jobs }}
                                </span>
                            </a>
                            <a href="{{ route('job.create') }}" class="btn mx-md-1 my-1 my-md-0 bg-primary"><i
                                    class="fas fa-plus mr-1"></i>
                                {{ __('create') }}
                            </a>
                            <button data-toggle="modal" data-target="#bulk_import_modal"
                                class="btn mx-md-1 my-1 my-md-0 bg-info"><i class="fas fa-plus mr-1"></i>
                                {{ __('bulk_import') }}
                            </button>
                            {{-- <a href="{{ route('admin.job.bulk.index') }}" class="btn bg-info"><i class="fas fa-plus mr-1"></i>
                                {{ __('bulk_import') }}
                            </a> --}}
                            @if (request()->anyFilled(['title', 'job_category', 'job_type', 'experience', 'filter_by', 'posted_by', 'location']))
                                <a href="{{ route('job.index') }}" class="btn bg-danger"><i class="fas fa-times"></i>
                                    &nbsp;{{ __('clear') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Filter  --}}
                <form id="formSubmit" action="{{ route('job.index') }}" method="GET" onchange="this.submit();">
                    <div class="card-body border-bottom row">
                        <div class="col-xl-2 col-lg-4 col-md-6 col-12">
                            <label>{{ __('search') }}</label>
                            <input name="title" type="text" placeholder="{{ __('search') }}" class="form-control"
                                value="{{ request('title') }}">
                        </div>
                        <div class="col-xl-2 col-lg-4 col-md-6 col-12">
                            <label>{{ __('job_type') }}</label>
                            <select name="job_type" class="form-control select2bs4">
                                <option value="">
                                    {{ __('all') }}
                                </option>
                                @foreach ($job_types as $job_type)
                                    <option {{ request('job_type') && request('job_type') == $job_type->slug ? 'selected' : '' }}
                                        value="{{ $job_type->slug }}">
                                        {{ $job_type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-xl-2 col-lg-4 col-md-6 col-12">
                            <label>{{ __('Location') }}</label>
                            <select name="location" class="form-control select2bs4">
                                <option value="">{{ __('all') }}</option>
                                <option {{ request('location') === 'pakistan' ? 'selected' : '' }} value="pakistan">
                                    Pakistan ({{ $locations['pakistan'] }})
                                </option>
                                <option {{ request('location') === 'outside' ? 'selected' : '' }} value="outside">
                                    {{ __('Outside Pakistan') }} ({{ $locations['outside'] }})
                                </option>
                                <option {{ request('location') === 'none' ? 'selected' : '' }} value="none">
                                    {{ __('Country not selected') }} ({{ $locations['none'] }})
                                </option>
                                @if ($locations['countries'])
                                    <optgroup label="{{ __('Other countries') }}">
                                        @foreach ($locations['countries'] as $country => $total)
                                            <option {{ request('location') === $country ? 'selected' : '' }}
                                                value="{{ $country }}">{{ $country }} ({{ $total }})</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        </div>
                        <div class="col-xl-2 col-lg-4 col-md-6 col-12">
                            <label>{{ __('filter_by') }}</label>
                            <select name="filter_by" class="form-control select2bs4">
                                <option {{ request('filter_by') ? '' : 'selected' }} value="">
                                    {{ __('all') }}
                                </option>
                                <option {{ request('filter_by') == 'active' ? 'selected' : '' }} value="active">
                                    {{ __('publish') }}
                                </option>
                                <option {{ request('filter_by') == 'pending' ? 'selected' : '' }} value="pending">
                                    {{ __('pending') }}
                                </option>
                                <option {{ request('filter_by') == 'expired' ? 'selected' : '' }} value="expired">
                                    {{ __('expired') }}
                                </option>
                            </select>
                        </div>
                        <div class="col-xl-2 col-lg-4 col-md-6 col-12">
                            <label>{{ __('Posted By') }}</label>
                            <select name="posted_by" class="form-control select2bs4">
                                <option value="">{{ __('all') }}</option>
                                {{-- each name with the number of jobs the filter lists for it --}}
                                @foreach ($team_members as $member)
                                    <option {{ (string) request('posted_by') === (string) $member->id ? 'selected' : '' }}
                                        value="{{ $member->id }}">
                                        {{ $member->name }} ({{ number_format($posted_counts[$member->id] ?? 0) }}{{ $member->is_active ? '' : ', '.__('inactive') }})
                                    </option>
                                @endforeach
                                <option {{ request('posted_by') === 'none' ? 'selected' : '' }} value="none">
                                    {{ __('No team member') }} ({{ number_format($no_member_count) }})
                                </option>
                            </select>
                        </div>
                    </div>
                </form>
                <div class="card-body table-responsive p-0 m-0">
                    @include('backend.layouts.partials.message')
                    <div class="row">
                        <div class="col-sm-12 py-2" style="padding-left: 32px;">
                            <label class="d-inline-flex align-items-center gap-2">
                                <input type="checkbox" id="select-all" class="mr-2">
                                <span>{{ __('select_all') }}</span>
                            </label>
                            <button id="delete-selected" class="btn btn-danger ml-3">{{ __('selected_delete') }}</button>
                            <button id="active-job-selected" class="btn btn-info ml-3">Selected Active Jobs</button>

                        </div>
                    </div>
                    <div class="row">

                        <div class="col-sm-12">
                            <table class="ll-table table table-hover jobs-compact">
                                <thead>
                                    <tr>
                                        <th>{{ __('id') }}</th>
                                        <th>{{ __('job') }}</th>
                                        <th>{{ __('Posted By') }}</th>
                                        <th>{{ __('apply_on') }}</th>
                                        <th>{{ __('date') }}</th>
                                        @if (userCan('job.update'))
                                            <th>{{ __('status') }}</th>
                                        @endif
                                        <th>{{ __('action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if ($jobs->count() > 0)
                                        @foreach ($jobs as $job)
                                            <tr>
                                                <td class="nowrap">
                                                    <input id="job_{{ $job->id }}" type="checkbox" class="job-checkbox"
                                                        value="{{ $job->id }}">
                                                    <label for="job_{{ $job->id }}" class="mb-0">{{ $job->id }}</label>
                                                </td>
                                                {{-- title, company, type, category and city; salary and role
                                                     are on the job's details page --}}
                                                <td tabindex="0" class="job-cell">
                                                    <a href="{{ route('job.show', $job->id) }}" class="company">
                                                        @if ($job->company)
                                                            <img src="{{ asset($job->company->logo_url) }}" alt="image">
                                                        @else
                                                            <x-svg.briefcase-logo />
                                                        @endif
                                                        <div>
                                                            <h2>{{ $job->title }}</h2>
                                                            <p class="job-meta">
                                                                <span>{{ $job->company && $job->company->user ? $job->company->user->name : $job->company_name }}</span>
                                                                @if ($job->job_type)
                                                                    <span>·</span>
                                                                    <span>{{ $job->job_type->name }}</span>
                                                                @endif
                                                                @if ($job->is_remote)
                                                                    <span>·</span>
                                                                    <span>{{ __('remote') }}</span>
                                                                @endif
                                                            </p>
                                                            <p class="job-meta">
                                                                @if ($job->category)
                                                                    <span>{{ $job->category->name }}</span>
                                                                @endif
                                                                @if ($job->category && $job->exact_location)
                                                                    <span>·</span>
                                                                @endif
                                                                @if ($job->exact_location)
                                                                    <span>{{ $job->exact_location }}</span>
                                                                @endif
                                                                @if (trim((string) $job->country) === '')
                                                                    <span class="text-danger">({{ __('Country not selected') }})</span>
                                                                @endif
                                                            </p>
                                                        </div>
                                                    </a>
                                                </td>
                                                {{-- Only in-house accounts with job tracking on carry this;
                                                     every other job simply shows a dash. --}}
                                                <td tabindex="0" class="nowrap">
                                                    @if ($job->postingLog?->teamMember)
                                                        <div class="category">
                                                            <div>
                                                                <h3>{{ $job->postingLog->teamMember->name }}</h3>
                                                                <p>{{ $job->postingLog->source?->name }}</p>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                {{-- where candidates apply: the job's own link or email,
                                                     otherwise on our platform --}}
                                                <td tabindex="0" class="apply-cell">
                                                    @if ($job->apply_on === 'custom_url')
                                                        <small class="text-muted d-block">{{ __('url') }}</small>
                                                        @php
                                                            $applyUrl = trim((string) $job->apply_url);
                                                        @endphp
                                                        @if ($applyUrl === '')
                                                            <span class="text-danger">{{ __('Not set') }}</span>
                                                        @elseif (preg_match('#^https?://#i', $applyUrl))
                                                            <a href="{{ $applyUrl }}" target="_blank" rel="noopener noreferrer nofollow"
                                                                class="apply-link" title="{{ $applyUrl }}">{{ preg_replace('#^https?://(www\.)?#i', '', $applyUrl) }}</a>
                                                        @else
                                                            <span class="apply-link" title="{{ $applyUrl }}">{{ $applyUrl }}</span>
                                                        @endif
                                                    @elseif ($job->apply_on === 'email')
                                                        <small class="text-muted d-block">{{ __('email') }}</small>
                                                        @php
                                                            $applyEmail = trim((string) $job->apply_email);
                                                        @endphp
                                                        @if ($applyEmail === '')
                                                            <span class="text-danger">{{ __('Not set') }}</span>
                                                        @else
                                                            <a href="mailto:{{ $applyEmail }}" class="apply-link"
                                                                title="{{ $applyEmail }}">{{ $applyEmail }}</a>
                                                        @endif
                                                    @else
                                                        <span class="text-muted">{{ __('on_our_platform') }}</span>
                                                    @endif
                                                </td>
                                                {{-- the day the job was added, in Pakistan time (the time
                                                     shows on hover), then its deadline --}}
                                                <td tabindex="0" class="nowrap">
                                                    @php
                                                        $postedAt = $job->created_at?->copy()->timezone('Asia/Karachi');
                                                    @endphp
                                                    <small class="text-muted d-block">{{ __('Posted') }}</small>
                                                    @if ($postedAt)
                                                        <span title="{{ $postedAt->format('j M Y, g:i A') }}">{{ $postedAt->format('j M Y') }}</span>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                    <small class="text-muted d-block mt-2">{{ __('deadline') }}</small>
                                                    @if ($job->deadline)
                                                        {{ date('j M Y', strtotime($job->deadline)) }}
                                                        @if ($job->deadline <= now()->format('Y-m-d'))
                                                            <p class="text-danger mt-1">
                                                                <small>{{ __('deadline_expired') }}</small>
                                                            </p>
                                                        @endif
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                @if (userCan('job.update'))
                                                    <td tabindex="0">
                                                        <div class="d-flex job-status">
                                                            @if ($job->status == 'pending')
                                                                <form
                                                                    action="{{ route('admin.job.status.change', $job->id) }}"
                                                                    method="POST"
                                                                    id="job_status_pending_form_{{ $job->id }}">
                                                                    <div
                                                                        class="custom-control custom-radio custom-control-inline">
                                                                        @csrf
                                                                        @method('PUT')
                                                                        <input
                                                                            onclick="$('#job_status_pending_form_{{ $job->id }}').submit()"
                                                                            type="radio"
                                                                            id="status_input_pending_{{ $job->id }}"
                                                                            name="status"
                                                                            class="plan_type_selection custom-control-input"
                                                                            value="pending"
                                                                            {{ $job->status == 'pending' ? 'checked' : '' }}>
                                                                        <label class="custom-control-label"
                                                                            for="status_input_pending_{{ $job->id }}">{{ __('pending') }}</label>
                                                                    </div>
                                                                </form>
                                                            @endif
                                                            @if ($job->status == 'active' || $job->status == 'pending')
                                                                <form
                                                                    action="{{ route('admin.job.status.change', $job->id) }}"
                                                                    method="POST"
                                                                    id="job_status_publish_form_{{ $job->id }}">
                                                                    <div
                                                                        class="custom-control custom-radio custom-control-inline">
                                                                        @csrf
                                                                        @method('PUT')
                                                                        <input
                                                                            onclick="$('#job_status_publish_form_{{ $job->id }}').submit()"
                                                                            type="radio"
                                                                            id="status_input_publish_{{ $job->id }}"
                                                                            name="status"
                                                                            class="plan_type_selection custom-control-input"
                                                                            value="active"
                                                                            {{ $job->status == 'active' ? 'checked' : '' }}>
                                                                        <label class="custom-control-label"
                                                                            for="status_input_publish_{{ $job->id }}">{{ __('publish') }}</label>
                                                                    </div>
                                                                </form>
                                                            @endif
                                                            @if ($job->status == 'active' || $job->status == 'expired')
                                                                <form
                                                                    action="{{ route('admin.job.status.change', $job->id) }}"
                                                                    method="POST"
                                                                    id="job_status_unpublish_form_{{ $job->id }}">
                                                                    <div
                                                                        class="custom-control custom-radio custom-control-inline">
                                                                        @csrf
                                                                        @method('PUT')
                                                                        <input disabled
                                                                            onclick="$('#job_status_unpublish_form_{{ $job->id }}').submit()"
                                                                            type="radio"
                                                                            id="status_input_unpublish_{{ $job->id }}"
                                                                            name="status"
                                                                            class="plan_type_selection custom-control-input expired_radio"
                                                                            value="expired"
                                                                            {{ $job->status == 'expired' ? 'checked' : '' }}>
                                                                        <label
                                                                            @if ($job->status == 'expired') class="custom-control-label expired_radio" @else class="custom-control-label " @endif
                                                                            data-toggle="tooltip"
                                                                            title="{{ __('expired_status_depend_on_deadline') }}"
                                                                            for="status_input_unpublish_{{ $job->id }}">{{ __('expired') }}</label>
                                                                    </div>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    </td>
                                                @endif
                                                <td class="job-actions">
                                                    <a data-toggle="tooltip" data-placement="top"
                                                        title="{{ __('view_details') }}"
                                                        href="{{ route('job.show', $job->id) }}"
                                                        class="btn ll-p-0">
                                                        <x-svg.eye :width="18" :height="18" />
                                                    </a>
                                                    @if (userCan('job.update'))
                                                        <a data-toggle="tooltip" data-placement="top"
                                                            title="{{ __('edit') }}"
                                                            href="{{ route('job.edit', $job->id) }}"
                                                            class="btn ll-p-0">
                                                            <x-svg.table-edit />
                                                        </a>
                                                    @endif
                                                    <a target="_blank" data-toggle="tooltip" data-placement="top"
                                                        title="{{ __('view_frontend') }}"
                                                        href="{{ route('website.job.details', $job->slug) }}"
                                                        class="btn ll-p-0">
                                                        <x-svg.table-link />
                                                    </a>
                                                    <a data-toggle="tooltip" data-placement="top"
                                                        title="{{ __('clone') }}"
                                                        href="{{ route('admin.job.clone', $job->slug) }}"
                                                        class="btn ll-p-0">
                                                        <x-svg.table-clone />
                                                    </a>
                                                    @if (userCan('job.delete'))
                                                        <form action="{{ route('job.destroy', $job->id) }}"
                                                            method="POST" class="d-inline">
                                                            @method('DELETE')
                                                            @csrf
                                                            <button data-toggle="tooltip" data-placement="top"
                                                                title="{{ __('delete') }}"
                                                                onclick="return confirm('{{ __('are_you_sure_you_want_to_delete_this_item') }}');"
                                                                class="btn ll-p-0">
                                                                <x-svg.table-delete />
                                                            </button>
                                                        </form>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="7" class="text-center">{{ __('no_data_found') }}</td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @if ($jobs->total() > $jobs->perPage())
                        <div class="mt-3 d-flex justify-content-center">
                            {{ $jobs->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="bulk_import_modal" tabindex="-1" role="dialog"
        aria-labelledby="bulk_import_modalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-md" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLongTitle">{{ __('bulk_import') }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('admin.job.bulk.import') }}" method="post" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-warning" role="alert">
                            Before importing, please download the example file and match the fields structure. If any field
                            data is missing, the system will generate it
                        </div>
                        <div class="form-group">
                            <label for="experience">{{ __('example_file') }}</label> <br>
                            <a href="/backend/dummy/job_example.xlsx" target="_blank" class="btn btn-primary btn-block">
                                <i class="fas fa-download"></i>
                                {{ __('download') }} {{ __('example_file') }}
                            </a>
                        </div>
                        <hr>
                        <div class="form-group">
                            <label for="company_id">{{ __('company') }}</label> <br>
                            <select required name="company"
                                class="form-control select2bs4 @error('company') is-invalid @enderror" id="experience">
                                <option value=""> {{ __('select') }} {{ __('company') }}</option>
                                @foreach ($companies as $company)
                                    <option {{ $company->id == old('company') ? 'selected' : '' }}
                                        value="{{ $company->id }}"> {{ $company->user->name ?? '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="experience">{{ __('choose_file') }}</label> <br>
                            <input type="file" class="form-control dropify" name="import_file"
                                data-allowed-file-extensions='["csv", "xlsx","xls"]' accept=".csv,.xlsx,.xls"
                                data-max-file-size="3M">
                            @error('import_file')
                                <span class="invalid-feedback d-block" role="alert">{{ __($message) }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary"
                            data-dismiss="modal">{{ __('close') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('submit') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        $(document).ready(function() {
            validate();
            $('#title').keyup(validate);
        });

        function validate() {
            if ($('#title')?.val()?.length > 0) {
                $('#crossB').removeClass('d-none');
            } else {
                $('#crossB').addClass('d-none');
            }
        }

        function RemoveFilter(id) {
            $('#' + id).val('');
            $('#formSubmit').submit();
        }
    </script>

    <script>
        // Add this script in your HTML file or separate JS file
        $(document).ready(function() {
            // Add this script in your HTML file or separate JS file
            $(document).ready(function() {
                // Select all checkboxes
                $('#select-all').click(function(event) {
                    if (this.checked) {
                        $('.job-checkbox').each(function() {
                            this.checked = true;
                        });
                    } else {
                        $('.job-checkbox').each(function() {
                            this.checked = false;
                        });
                    }
                });

                // Handle delete selected button click
                $('#delete-selected').click(function() {
                    var selectedJobs = [];
                    $('.job-checkbox:checked').each(function() {
                        selectedJobs.push($(this).val());
                    });

                    if (selectedJobs.length === 0) {
                        toastr.warning('{{ __('Select at least one job first.') }}');
                        return;
                    }

                    if (!confirm('{{ __('Permanently delete the selected jobs? This cannot be undone.') }}')) {
                        return;
                    }

                    // AJAX request to delete selected jobs
                    $.ajax({
                        url: '{{ route('jobs.deleteSelected') }}',
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            ids: selectedJobs
                        },
                        success: function(response) {
                            if (response.skipped > 0) {
                                toastr.warning(response.message);
                            } else {
                                toastr.success(response.message);
                            }
                            setTimeout(function() {
                                window.location.reload();
                            }, 1200);
                        },
                        error: function(xhr, status, error) {
                            console.error(error);
                            toastr.error('{{ __('something_went_wrong') }}');
                        }
                    });
                });

                // Handle delete selected button click
                $('#active-job-selected').click(function() {
                    var selectedJobs = [];
                    $('.job-checkbox:checked').each(function() {
                        selectedJobs.push($(this).val());
                    });

                    function showSuccessMessage(message) {
                        toastr.success(message);
                    }
                    // AJAX request to delete selected jobs
                    $.ajax({
                        url: '{{ route('admin.bulkjob.status.change') }}',
                        data: {
                            job_ids: selectedJobs,
                            status: 'active',
                        },
                        success: function(response) {

                            showSuccessMessage('{{ __('job_status_changed')}}');
                            window.location.reload()
                        },
                        error: function(xhr, status, error) {
                            console.error(error);
                        }
                    });
                });

            });

        });
    </script>
@endsection

@section('style')
    <style>
        .select2-results__option[aria-selected=true] {
            display: none;
        }

        .select2-container--bootstrap4 .select2-selection--multiple .select2-selection__choice {
            color: #fff;
            border: 1px solid #fff;
            background: #007bff;
            border-radius: 30px;
        }

        .select2-container--bootstrap4 .select2-selection--multiple .select2-selection__choice__remove {
            color: #fff;
        }

        /* compact job list: no sideways scrolling */
        .jobs-compact td,
        .jobs-compact th {
            vertical-align: middle;
        }

        .jobs-compact .nowrap,
        .jobs-compact .job-actions {
            white-space: nowrap;
        }

        .jobs-compact .job-cell {
            min-width: 280px;
            white-space: normal;
        }

        .jobs-compact .job-cell h2 {
            white-space: normal;
            line-height: 1.3;
            margin-bottom: 4px;
        }

        .jobs-compact .job-meta {
            flex-wrap: wrap;
        }

        /* long links and emails wrap to two lines at most, then are cut
           short; the full one shows on hover */
        .jobs-compact .apply-link {
            display: -webkit-box;
            -webkit-box-orient: vertical;
            -webkit-line-clamp: 2;
            max-width: 150px;
            overflow: hidden;
            overflow-wrap: anywhere;
            white-space: normal;
            line-height: 1.35;
        }

        /* status choices one under the other, to leave room for "Apply On" */
        .jobs-compact .job-status {
            flex-direction: column;
            gap: 4px;
        }

        .jobs-compact .job-actions .btn {
            padding: 0 3px;
        }

        /* Style  radio button */
        .expired_radio::after {
            content: "";
            display: inline-block;
            border-radius: 50%;
            margin-right: 8px;
            background-color: red;
        }
    </style>
@endsection
