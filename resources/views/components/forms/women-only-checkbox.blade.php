@props(['job' => null])

<div class="col-12 mt-3">
    <div class="form-check">
        <input type="hidden" name="is_women_only" value="0">
        <input type="checkbox" name="is_women_only" id="is_women_only" value="1"
            class="form-check-input @error('is_women_only') is-invalid @enderror"
            aria-describedby="is-women-only-help"
            @checked(old('is_women_only', $job?->is_women_only ?? false))>
        <label class="form-check-label" for="is_women_only">
            {{ __('This job is only for women') }}
            <span class="text-muted">({{ __('Optional') }})</span>
        </label>
        <small id="is-women-only-help" class="d-block text-muted mt-1">
            {{ __('Select this if only women can apply. The job will then show under the "Jobs for Women" filter.') }}
        </small>
        @error('is_women_only')
            <span class="invalid-feedback d-block" role="alert">{{ $message }}</span>
        @enderror
    </div>
</div>
