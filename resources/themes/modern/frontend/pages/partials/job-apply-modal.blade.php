{{-- Apply: choose or add a CV, cover letter, and the employer's own questions --}}
@php $again = $errors->any() || old('cover_letter') || old('resume_id') || request('apply'); @endphp

<div class="modal" id="cvModal" role="dialog" aria-modal="true" aria-labelledby="cvModalLabel" @unless ($again) hidden @endunless>
    <div class="modal__box">
        <button class="btn btn-ghost btn-sm btn-icon modal__close" type="button" data-modal-close aria-label="{{ __('close') }}"><i class="bi bi-x-lg"></i></button>
        <h2 id="cvModalLabel">{{ __('apply_job') }}: {{ $job->title }}</h2>

        <form action="{{ route('website.job.apply', $job->slug) }}" method="POST" class="form-stack" data-busy-submit>
            @csrf
            <input type="hidden" name="id" value="{{ $job->id }}">
            <x-iw.field name="resume_id" :label="__('choose_resume')" required>
                <select class="select" id="resume_id" name="resume_id" required>
                    <option value="">{{ __('select_one') }}</option>
                    @foreach ($resumes as $resume)<option value="{{ $resume->id }}" @selected(old('resume_id') == $resume->id)>{{ $resume->name }}</option>@endforeach
                </select>
                <button type="button" class="btn btn-soft btn-sm" data-toggle-panel="newResume" aria-expanded="false"><i class="bi bi-plus-lg"></i>{{ __('add_cv_resume') }}</button>
            </x-iw.field>

            {{-- sent on its own by the script below, not with the application --}}
            <div class="card form-stack" id="newResume" hidden>
                <x-iw.field :label="__('cv_resume_name')" for="resume_name_input" required>
                    <input type="text" class="input" id="resume_name_input" form="noForm" placeholder="{{ __('cv_resume_name') }}">
                    <span class="field__error" data-error="resume_name"></span>
                </x-iw.field>
                <x-iw.field :label="__('upload_cv_resume')" for="resume_file_input" :help="__('available_format').' - PDF. '.__('maximum_file_size').' - 5 MB'" required>
                    <input type="file" class="input input--file" id="resume_file_input" form="noForm" accept="application/pdf">
                    <span class="field__error" data-error="resume_file"></span>
                </x-iw.field>
                <button type="button" class="btn btn-primary btn-sm" id="saveResume">{{ __('add_cv_resume') }}</button>
            </div>

            <x-iw.field name="cover_letter" :label="__('cover_letter')" required>
                <textarea class="textarea @error('cover_letter') is-invalid @enderror" id="cover_letter" name="cover_letter" rows="6" required>{{ old('cover_letter') }}</textarea>
            </x-iw.field>

            @if ($questions->count())
                <h3 class="card-title tag-title mb-0">{{ __('Client wants to know') }}</h3>
                @foreach ($questions as $question)
                    <x-iw.field :name="'question_'.$question->id" :label="$question->title" :required="(bool) $question->required">
                        <input type="text" class="input" id="question_{{ $question->id }}" name="question_{{ $question->id }}" value="{{ old('question_'.$question->id) }}" @required($question->required)>
                    </x-iw.field>
                @endforeach
            @endif

            <div class="form-actions mt-0">
                <button type="button" class="btn btn-outline" data-modal-close>{{ __('cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('apply_now') }}</button>
            </div>
        </form>
    </div>
</div>

@push('script')
    <script>
        // add a CV without leaving the form, then pick it
        document.getElementById('saveResume').addEventListener('click', function() {
            var button = this, name = document.getElementById('resume_name_input'), file = document.getElementById('resume_file_input');
            var data = new FormData();
            data.append('_token', @js(csrf_token()));
            data.append('type', 'ajax');
            data.append('resume_name', name.value);
            if (file.files[0]) data.append('resume_file', file.files[0]);
            document.querySelectorAll('#newResume [data-error]').forEach(function(el) { el.textContent = ''; });
            button.disabled = true;

            $.ajax({ url: @js(route('candidate.resume.store.ajax')), type: 'post', data: data, processData: false, contentType: false, dataType: 'json' })
                .done(function(response) {
                    toastr.success(response.success);
                    name.value = file.value = '';
                    document.getElementById('newResume').hidden = true;
                    $.post(@js(route('candidate.get.resume.ajax')), { _token: @js(csrf_token()) }, function(resumes) {
                        var select = document.getElementById('resume_id'), known = [].map.call(select.options, function(o) { return o.value; });
                        resumes.forEach(function(resume) {
                            if (known.indexOf(String(resume.id)) === -1) select.add(new Option(resume.name, resume.id, true, true));
                        });
                    }, 'json');
                })
                .fail(function(response) {
                    var errors = (response.responseJSON || {}).errors || { resume_file: [@js(__('something_went_wrong'))] };
                    Object.keys(errors).forEach(function(key) {
                        var el = document.querySelector('#newResume [data-error="' + key + '"]');
                        if (el) el.textContent = errors[key];
                    });
                })
                .always(function() { button.disabled = false; });
        });
    </script>
@endpush
