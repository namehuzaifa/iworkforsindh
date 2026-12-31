@extends('backend.layouts.app')

@section('title')
    {{ __('Candidates by district') }}
@endsection

@section('breadcrumbs')
    <div class="row mb-2">
        <div class="col-sm-6">
            <h1 class="m-0">{{ __('Candidates by district') }}</h1>
        </div>
        <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('dashboard') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('candidate.index') }}">{{ __('Candidates') }}</a></li>
                <li class="breadcrumb-item active">{{ __('Candidates by district') }}</li>
            </ol>
        </div>
    </div>
@endsection

@section('style')
    <link rel="stylesheet" href="https://cdn.datatables.net/2.2.2/css/dataTables.dataTables.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/3.2.2/css/buttons.dataTables.css">
@endsection

@section('content')
    <div class="card">
        <table id="regionTable" class="table table-hover">
            <thead>
                <tr>
                    <th>{{ __('District') }}</th>
                    <th>{{ __('Number of candidates') }}</th>
                    <th>{{ __('action') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($regionCounts as $region)
                    <tr>
                        <td>{{ $region->district }}</td>
                        <td data-order="{{ $region->total }}">{{ number_format($region->total) }}</td>
                        <td><a href="{{ route('candidates.region', $region->district) }}">{{ __('View candidates') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection

@section('script')
    <script src="https://cdn.datatables.net/2.2.2/js/dataTables.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.2.2/js/dataTables.buttons.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.2.2/js/buttons.dataTables.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/3.2.2/js/buttons.html5.min.js"></script>
    <script>
        jQuery(document).ready(function() {
            jQuery('#regionTable').DataTable({
                pageLength: 50,
                order: [[1, 'desc']],
                layout: {
                    topStart: {
                        buttons: ['copyHtml5', 'excelHtml5', 'csvHtml5', 'pdfHtml5'].map(function (kind) {
                            return { extend: kind, exportOptions: { columns: [0, 1] } };
                        })
                    }
                }
            });
        });
    </script>
@endsection
