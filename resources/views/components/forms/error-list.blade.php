{{-- What stopped the form, at the top of it, so nothing is missed on a long page. --}}
@if ($errors->any())
    <div class="alert alert-danger mt-3 mb-0" role="alert" id="form-errors">
        <strong>{{ __('Please correct the following and save again:') }}</strong>
        <ul class="mb-0 pl-3">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif
