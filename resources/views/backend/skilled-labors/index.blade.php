@extends('backend.layouts.app')

@section('title')
    {{ __('Skilled labour') }}
@endsection

@section('breadcrumbs')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">{{ $riderId && $riders->firstWhere('id', (int) $riderId) ? 'Skilled Labors Registered by '.$riders->firstWhere('id', (int) $riderId)->name : 'All Skilled Labors' }}</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('dashboard') }}</a></li>
                <li class="breadcrumb-item active">{{ __('Skilled labour') }}</li>
            </ol>
        </div>
    </div>
@endsection

@section('content')

    <!-- DataTable CSS CDN -->
    {{-- <link rel="stylesheet" href="https://cdn.datatables.net/2.2.2/css/dataTables.dataTables.css"> --}}

    <!-- DataTable Buttons CSS CDN -->
    {{-- <link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.2.2/css/buttons.dataTables.css"> --}}
    
    <div class="card ui-panel">
        {{-- Filters --}}
        <form action="{{ route('admin-skilled-labour.index') }}" method="GET" class="d-flex flex-wrap align-items-center mb-3" style="gap: 8px;">
            <div class="input-group" style="max-width: 280px;">
                <input type="text" name="keyword" value="{{ request('keyword') }}" class="form-control"
                    placeholder="Search name, phone or CNIC...">
                <div class="input-group-append">
                    <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                </div>
            </div>

            <select name="gender" class="form-control" style="max-width: 150px;" onchange="this.form.submit()">
                <option value="">All Genders</option>
                <option value="male" {{ request('gender') === 'male' ? 'selected' : '' }}>Male</option>
                <option value="female" {{ request('gender') === 'female' ? 'selected' : '' }}>Female</option>
                <option value="other" {{ request('gender') === 'other' ? 'selected' : '' }}>Other</option>
            </select>

            <select name="rider" class="form-control" style="max-width: 260px;" onchange="this.form.submit()">
                <option value="">All Riders</option>
                @foreach ($riders as $rider)
                    <option value="{{ $rider->id }}" {{ (string) $riderId === (string) $rider->id ? 'selected' : '' }}>
                        {{ $rider->name }} ({{ $rider->email }})
                    </option>
                @endforeach
            </select>

            <select name="status" class="form-control" style="max-width: 150px;" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="1" {{ request('status') === '1' ? 'selected' : '' }}>{{ __('activated') }}</option>
                <option value="0" {{ request('status') === '0' ? 'selected' : '' }}>{{ __('deactivated') }}</option>
            </select>

            <select name="added_by" class="form-control" style="max-width: 200px;" onchange="this.form.submit()">
                <option value="">Added by: Anyone</option>
                <option value="rider" {{ request('added_by') === 'rider' ? 'selected' : '' }}>Added by: Rider</option>
                <option value="candidate" {{ request('added_by') === 'candidate' ? 'selected' : '' }}>Added by: Candidate (self)</option>
            </select>

            @if (request()->anyFilled(['keyword', 'gender', 'rider', 'status', 'added_by']) || $riderId)
                <a href="{{ route('admin-skilled-labour.index') }}" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Clear
                </a>
            @endif

            <span class="text-muted ml-auto">{{ $labors->total() }} {{ $labors->total() == 1 ? 'labor' : 'labors' }} found</span>
        </form>

        <table id="regionTable" class="table table-bordered table-striped">

            <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    {{-- <th>Email</th> --}}
                    <th>Phone</th>
                    <th>Gender</th>
                    <th>Profession</th>
                    <th>Added By</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @if ($labors->isEmpty())
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No skilled labors found</td>
                    </tr>
                @endif
                @foreach($labors as $labor)
                    <tr>
                        <td><img src="{{ asset($labor->image) }}" class="card-img-top labor-image" alt="{{ $labor->name }}"></td>
                        <td>{{ $labor->name }}</td>
                        {{-- <td>{{ $labor->email }}</td> --}}
                        <td>{{ $labor->phone }}</td>
                        <td>{{ $labor->gender }}</td>
                        <td>{{ $labor->profession->name }}</td>
                        <td>
                            {{ $labor->user?->name }} <br> {{ $labor->user?->email }}
                            @if ($labor->user && $labor->user->role !== 'rider')
                                <br><span class="badge badge-info">Candidate (self)</span>
                            @endif
                        </td>
                        <td>
                            <a href="javascript:void(0)" class="active-status">
                                <label class="switch ">
                                    <input data-id="{{ $labor->id }}" type="checkbox"
                                        class="success status-switch change-active-status"
                                        {{ $labor->status == 1 ? 'checked' : '' }}>
                                    <span class="slider round"></span>
                                </label>
                                <p class="{{ $labor->status == 1 ? 'active' : '' }}" id="status_{{ $labor->id }}">
                                    {{ $labor->status == 1 ? __('activated') : __('deactivated') }}</p>
                            </a>
                            @if ($labor->hidden_by_owner)
                                <span class="badge badge-secondary" title="The candidate has hidden their listing from the website">Hidden by candidate</span>
                            @endif
                            <p>{{ $labor->created_at }}</p>
                        </td>
                        <td>
                            <a href="{{ route('admin-skilled-labour.edit', $labor->id) }}">Edit</a> |
                            <a href="{{ route('skilled-labour.details', $labor->id) }}">View</a> |
                           
                            <form action="{{ route('admin-skilled-labour.destroy', $labor->id) }}" method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this skilled labor?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                            </form>
                                                    
                        </td>                    
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $labors->links() }}

    </div>
@endsection
@section('style')
    <style>
        .labor-image{
            width: 50px !important;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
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

<!-- DataTable JS CDN -->
{{-- <script src="https://cdn.datatables.net/2.2.2/js/dataTables.js"></script> --}}

<!-- DataTable Buttons JS CDN -->
{{-- <script src="https://cdn.datatables.net/buttons/3.2.2/js/dataTables.buttons.js"></script> --}}

<!-- DataTable Buttons Extension for Export -->
{{-- <script src="https://cdn.datatables.net/buttons/3.2.2/js/buttons.dataTables.js"></script> --}}

<!-- JSZip for Excel export -->
{{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script> --}}

<!-- PDFMake for PDF export -->
{{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script> --}}

<!-- PDFMake Fonts -->
{{-- <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script> --}}

<!-- DataTable Buttons HTML5 for Export Options (CSV, Excel, PDF) -->
{{-- <script src="https://cdn.datatables.net/buttons/3.2.2/js/buttons.html5.min.js"></script> --}}
<script>
    jQuery(document).ready(function() {
        // jQuery('#regionTable').DataTable({
        //     "pageLength" : 25,
        //     "order": [[0, 'asc']], 
        //     layout: {
        //         topStart: {
        //             buttons: ['copyHtml5', 'excelHtml5', 'csvHtml5', 'pdfHtml5']
        //         }
        //     }
        // });

        $(document).on("change",".status-switch",function() {
        // $('.status-switch').on('change', function() {
            var status = $(this).prop('checked') == true ? 1 : 0;
            var id = $(this).data('id');
            var checkbox = $(this);
            $.ajax({
                type: "POST",
                dataType: "json",
                url: '{{ route('labor.status.change') }}',
                data: {
                    'status': status,
                    'id': id,
                    '_token': '{{ csrf_token() }}'
                },
                success: function(response) {
                    toastr.success(response.message, 'Success');
                },
                error: function() {
                    checkbox.prop('checked', !status);
                    $(`#status_${id}`).text(status ? "{{ __('deactivated') }}" : "{{ __('activated') }}");
                    toastr.error('Failed to update status. Please try again.');
                }
            });

            if (status == 1) {
                $(`#status_${id}`).text("{{ __('activated') }}")
            }else{
                $(`#status_${id}`).text("{{ __('deactivated') }}")
            }
        });
    });
</script>
@endsection