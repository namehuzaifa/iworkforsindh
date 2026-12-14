@extends('backend.layouts.app')
@section('title')
    {{ __('candidate_list') }}
@endsection
@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between">
                        <h3 class="card-title line-height-36">{{ __('candidate_list') }}</h3>
                        <div>
                            <div class="btn-group">
                                <a href="#" class="btn bg-primary">
                                    <i class="fas fa-download mr-1"></i> Export
                                </a>
                                <button type="button" class="btn bg-primary dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <span class="sr-only">Toggle Dropdown</span>
                                </button>
                                <div class="dropdown-menu">
                                    <a class="dropdown-item" href="{{ route('candidate.export', 'csv') }}">CSV</a>
                                    <a class="dropdown-item" href="{{ route('candidate.export', 'pdf') }}">PDF</a>
                                    <a class="dropdown-item" href="{{ route('candidate.export', 'xlsx') }}">Excel</a>
                                    <!-- Add more options for different export formats if needed -->
                                </div>
                            </div>
                            
                            @if (userCan('candidate.create'))
                                <a href="{{ route('candidate.create') }}" class="btn bg-primary"><i
                                        class="fas fa-plus mr-1"></i> {{ __('create') }}
                                </a>
                            @endif
                            @if (request('keyword') || request('ev_status') || request('sort_by') || request('profile') || request('via'))
                                <a href="{{ route('candidate.index') }}" class="btn bg-danger"><i
                                        class="fas fa-times"></i>&nbsp; {{ __('clear') }}
                                </a>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Filter  --}}
                <form id="formSubmit" action="{{ route('candidate.index') }}" method="GET" onchange="this.submit();">
                    <div class="card-body border-bottom row">
                        <div class="col-lg-4 col-md-6 col-12">
                            <label>{{ __('search') }}</label>
                            <input name="keyword" type="text" placeholder="Name, email, CNIC or mobile" class="form-control"
                                value="{{ request('keyword') }}">
                        </div>
                        <div class="col-lg-2 col-md-6 col-12">
                            <label>Profile</label>
                            <select name="profile" class="form-control select2bs4 w-100-p">
                                <option value="">{{ __('all') }}</option>
                                <option {{ request('profile') == 'complete' ? 'selected' : '' }} value="complete">Complete</option>
                                <option {{ request('profile') == 'incomplete' ? 'selected' : '' }} value="incomplete">Incomplete</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6 col-12">
                            <label>Signed up from</label>
                            <select name="via" class="form-control select2bs4 w-100-p">
                                <option value="">{{ __('all') }}</option>
                                @foreach (\App\Models\User::SIGNUP_SOURCES as $via => $label)
                                    <option {{ request('via') == $via ? 'selected' : '' }} value="{{ $via }}">{{ $label }}</option>
                                @endforeach
                                <option {{ request('via') == 'unknown' ? 'selected' : '' }} value="unknown">Not recorded (older)</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6 col-12">
                            <label>{{ __('email_verification') }}</label>
                            <select name="ev_status" class="form-control select2bs4 w-100-p">
                                <option value="">
                                    {{ __('all') }}
                                </option>
                                <option {{ request('ev_status') == 'true' ? 'selected' : '' }} value="true">
                                    {{ __('verified') }}
                                </option>
                                <option {{ request('ev_status') == 'false' ? 'selected' : '' }} value="false">
                                    {{ __('not_verified') }}
                                </option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6 col-12">
                            <label>{{ __('sort_by') }}</label>
                            <select name="sort_by" class="form-control select2bs4 w-100-p">
                                <option {{ !request('sort_by') || request('sort_by') == 'latest' ? 'selected' : '' }}
                                    value="latest" selected>
                                    {{ __('latest') }}
                                </option>
                                <option {{ request('sort_by') == 'oldest' ? 'selected' : '' }} value="oldest">
                                    {{ __('oldest') }}
                                </option>
                            </select>
                        </div>
                    </div>
                </form>

                {{-- Table  --}}
                <div class="card-body table-responsive p-0">
                    <table class="ll-table table table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th>{{ __('candidate') }}</th>
                                <th>Mobile / CNIC</th>
                                <th>{{ __('profession') }} / City</th>
                                <th>Profile / Joined from</th>
                                <th>Applied</th>
                                @if (userCan('candidate.update'))
                                <th>Account / Email</th>
                                @endif
                                @if (userCan('candidate.update') || userCan('candidate.delete'))
                                    <th width="12%">{{ __('action') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @if ($candidates->count() > 0)
                                @foreach ($candidates as $candidate)
                                    <tr>
                                        <td tabindex="0">
                                            <a href="{{ route('candidate.show', $candidate->id) }}"  class="company">
                                                <img src="{{ $candidate->photo }}" alt="image">
                                                <div>
                                                    <h2>{{ $candidate->user->name }}</h2>
                                                    <p>{{ $candidate->user->email }}</p>
                                                </div>
                                            </a>
                                        </td>
                                        <td tabindex="0" class="cand-meta">
                                            @if ($candidate->user->phone)
                                                <a href="tel:{{ $candidate->user->phone }}">{{ \App\Support\PakistanId::formatPhone($candidate->user->phone) }}</a>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                            <small>{{ $candidate->user->nic ? \App\Support\PakistanId::formatCnic($candidate->user->nic) : '-' }}</small>
                                        </td>
                                        <td tabindex="0" class="cand-meta">
                                            {{ $candidate->profession && ($candidate->profile_completed_at || $candidate->profession_id != $firstProfessionId) ? $candidate->profession->name : '-' }}
                                            <small>{{ $candidate->district ?: ($candidate->place ?: '-') }}</small>
                                        </td>
                                        <td tabindex="0" class="cand-meta">
                                            @if ($candidate->profile_completed_at)
                                                <span class="badge badge-success" title="Completed {{ $candidate->profile_completed_at->copy()->timezone('Asia/Karachi')->format('d M Y, h:i A') }}">Complete</span>
                                            @else
                                                <span class="badge badge-warning">Incomplete</span>
                                            @endif
                                            <small>
                                                @if ($candidate->user->registered_via === \App\Models\User::SIGNUP_APP)
                                                    <span class="signup-via signup-via--app" title="Signed up in the mobile app"><i class="fas fa-mobile-alt"></i> App</span>
                                                @elseif ($candidate->user->registered_via === \App\Models\User::SIGNUP_WEBSITE)
                                                    <span class="signup-via signup-via--web" title="Signed up on the website"><i class="fas fa-globe"></i> Website</span>
                                                @elseif ($candidate->user->registered_via === \App\Models\User::SIGNUP_ADMIN)
                                                    <span class="signup-via" title="Added by an admin"><i class="fas fa-user-shield"></i> Admin</span>
                                                @endif
                                                {{ $candidate->created_at?->copy()->timezone('Asia/Karachi')->format('d M Y') }}
                                            </small>
                                        </td>
                                        <td tabindex="0">
                                            {{ $candidate->applied_jobs_count }}
                                        </td>
                                        @if (userCan('candidate.update'))
                                            <td tabindex="0">
                                                <a href="javascript:void(0)" class="active-status">
                                                    <label class="switch ">
                                                        <input data-id="{{ $candidate->user_id }}" type="checkbox"
                                                            class="success status-switch change-active-status"
                                                            {{ $candidate->user->status == 1 ? 'checked' : '' }}>
                                                        <span class="slider round"></span>
                                                    </label>
                                                    <p class="{{ $candidate->user->status == 1 ? 'active' : '' }}" id="status_{{ $candidate->user_id }}">
                                                        {{ $candidate->user->status == 1 ? __('activated') : __('deactivated') }}</p>
                                                </a>
                                                <a href="javascript:void(0)" class="active-status mt-1">
                                                    <label class="switch ">
                                                        <input data-userid="{{ $candidate->user_id }}" type="checkbox"
                                                            class="success email-verification-switch"
                                                            {{ $candidate->user->email_verified_at ? 'checked' : '' }}>
                                                        <span class="slider round"></span>
                                                    </label>
                                                    <p class="{{ $candidate->user->email_verified_at ? 'active' : '' }}" id="verification_status_{{ $candidate->user_id }}">
                                                        {{ $candidate->user->email_verified_at ? __('verified') : __('unverified') }}</p>
                                                </a>
                                            </td>
                                        @endif
                                        @if (userCan('candidate.update') || userCan('candidate.delete'))
                                            <td>
                                                @if (userCan('candidate.view'))
                                                    <a href="{{ route('candidate.show', $candidate->id) }}"
                                                        class="btn ll-btn ll-border-none">
                                                        {{__('view_profile')}}
                                                        <x-svg.table-btn-arrow />
                                                    </a>
                                                @endif
                                                @if (userCan('candidate.update'))
                                                    <a href="{{ route('candidate.edit', $candidate->id) }}"
                                                        class="btn ll-p-0">
                                                        <x-svg.table-edit />
                                                    </a>
                                                @endif
                                                @if (userCan('candidate.delete'))
                                                    <form action="{{ route('candidate.destroy', $candidate->id) }}"
                                                        method="POST" class="d-inline">
                                                        @method('DELETE')
                                                        @csrf
                                                        <button
                                                            onclick="return confirm('{{ __('are_you_sure_you_want_to_delete_this_item') }}');"
                                                            class="btn ll-p-0">
                                                            <x-svg.table-delete />
                                                        </button>
                                                    </form>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="8">
                                        {{ __('no_data_found') }}
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                    @if ($candidates->count())
                        <div class="mt-3 d-flex justify-content-center">
                            {{ $candidates->onEachSide(1)->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection

@section('style')
    <style>
        .cand-meta small {
            display: block;
            font-size: 12px;
            color: #6c757d;
            margin-top: 2px;
        }

        .signup-via {
            display: inline-block;
            padding: 0 6px;
            margin-right: 4px;
            border-radius: 3px;
            background: #e9ecef;
            color: #495057;
            font-weight: 600;
        }

        .signup-via i {
            margin-right: 2px;
        }

        .signup-via--app {
            background: #e3f2fd;
            color: #0d47a1;
        }

        .signup-via--web {
            background: #ede7f6;
            color: #4527a0;
        }

        .switch {
            position: relative;
            display: inline-block;
            width: 35px;
            height: 19px;
        }

        /* Hide default HTML checkbox */
        .switch input {
            display: none;
        }

        /* The slider */
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            -webkit-transition: .4s;
            transition: .4s;
        }

        .slider:before {
            position: absolute;
            content: "";
            height: 15px;
            width: 15px;
            left: 3px;
            bottom: 2px;
            background-color: white;
            -webkit-transition: .4s;
            transition: .4s;
        }

        input.success:checked+.slider {
            background-color: #28a745;
        }

        input:checked+.slider:before {
            -webkit-transform: translateX(15px);
            -ms-transform: translateX(15px);
            transform: translateX(15px);
        }

        /* Rounded sliders */
        .slider.round {
            border-radius: 34px;
        }

        .slider.round:before {
            border-radius: 50%;
        }
    </style>
@endsection

@section('script')
    <script src="{{ asset('backend') }}/plugins/bootstrap-switch/js/bootstrap-switch.min.js"></script>
    <script>
        $('.status-switch').on('change', function() {
            var status = $(this).prop('checked') == true ? 1 : 0;
            var id = $(this).data('id');
            $.ajax({
                type: "GET",
                dataType: "json",
                url: '{{ route('candidate.status.change') }}',
                data: {
                    'status': status,
                    'id': id
                },
                success: function(response) {
                    toastr.success(response.message, 'Success');
                }
            });

            if (status == 1) {
                $(`#status_${id}`).text("{{ __('activated') }}")
            }else{
                $(`#status_${id}`).text("{{ __('deactivated') }}")
            }
        });

        $('.email-verification-switch').on('change', function() {
            var status = $(this).prop('checked') == true ? 1 : 0;
            var id = $(this).data('userid');

            $.ajax({
                type: "GET",
                dataType: "json",
                url: '{{ route('company.verify.change') }}',
                data: {
                    'status': status,
                    'id': id
                },
                success: function(response) {
                    toastr.success(response.message, 'Success');
                }
            });

            if (status == 1) {
                $(`#verification_status_${id}`).text("{{ __('verified') }}")
            }else{
                $(`#verification_status_${id}`).text("{{ __('unverified') }}")
            }
        });
    </script>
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

        $('#formSubmit').on('change', function() {
            $(this).submit();
        });

        function RemoveFilter(id) {
            $('#' + id).val('');
            $('#formSubmit').submit();
        }
    </script>
@endsection
