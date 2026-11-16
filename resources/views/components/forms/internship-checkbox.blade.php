@props(['job' => null])

<div class="col-12 mt-3">
    <div class="form-check">
        <input type="hidden" name="is_internship" value="0">
        <input type="checkbox" name="is_internship" id="is_internship" value="1"
            class="form-check-input @error('is_internship') is-invalid @enderror"
            aria-describedby="is-internship-help"
            @checked(old('is_internship', $job?->is_internship ?? false))>
        <label class="form-check-label" for="is_internship">
            {{ __('This is an internship') }}
            <span class="text-muted">({{ __('Optional') }})</span>
        </label>
        <small id="is-internship-help" class="d-block text-muted mt-1">
            {{ __('Select this for internship opportunities. Leave it unchecked for regular jobs.') }}
        </small>
        @error('is_internship')
            <span class="invalid-feedback d-block" role="alert">{{ $message }}</span>
        @enderror
    </div>
</div>
