{{-- The pop-up of /skilled-helper asks for this address by AJAX; opened as a link it is a page of its own. --}}
@if (request()->ajax())
    @include('skilledLabor.partials.details')
@else
    @include('skilledLabor.partials.page')
@endif
