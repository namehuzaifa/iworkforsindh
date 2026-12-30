@extends('frontend.layouts.native')

@section('title', __('Set up your counselor account'))

@section('main')
    <section class="page-header">
        <div class="container narrow">
            <h1>{{ __('Set up your counselor account') }}</h1>
            <p>{{ __('Hello :name, you have been invited to be a counselor on :app.', ['name' => $invitation->name, 'app' => config('app.name')]) }}
                {{ __('Fill in the details below. After that you are logged in and can add your counseling sessions.') }}</p>
        </div>
    </section>

    <section class="section--sm">
        <div class="container narrow">
            <form id="setupForm" action="{{ route('counselor.invitation.accept', $token) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="card form-section">
                    <div class="form-section__head"><span class="icon-box"><i class="bi bi-person"></i></span><div><h2>{{ __('Account') }}</h2></div></div>
                    <div class="form-grid">
                        <x-iw.field for="email" :label="__('email')" :help="__('You will log in with this email.')">
                            <input class="input" id="email" type="email" value="{{ $invitation->email }}" disabled>
                        </x-iw.field>
                        <x-iw.field name="name" :label="__('full_name')" required>
                            <input class="input @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name', $invitation->name) }}" maxlength="255" autocomplete="name" required>
                        </x-iw.field>
                        <x-iw.field name="phone" :label="__('phone')" required>
                            <input class="input @error('phone') is-invalid @enderror" id="phone" name="phone" type="tel" value="{{ old('phone') }}" maxlength="20" placeholder="03XXXXXXXXX" autocomplete="tel" required>
                        </x-iw.field>
                        <x-iw.field name="nic" :label="__('CNIC')" required>
                            <input class="input @error('nic') is-invalid @enderror" id="nic" name="nic" type="text" value="{{ old('nic') }}" maxlength="15" inputmode="numeric" placeholder="{{ __('13 digits, e.g. 4210112345671') }}" autocomplete="off" required>
                        </x-iw.field>
                        <x-iw.field name="password" :label="__('password')" required :help="__('Use at least 8 characters.')">
                            <x-iw.password minlength="8" maxlength="100" />
                        </x-iw.field>
                        <x-iw.field name="password_confirmation" :label="__('confirm_password')" required>
                            <x-iw.password name="password_confirmation" data-same-as="password" />
                        </x-iw.field>
                    </div>
                </div>

                <div class="card form-section">
                    <div class="form-section__head"><span class="icon-box"><i class="bi bi-person-vcard"></i></span><div><h2>{{ __('Counselor profile') }}</h2><p>{{ __('Candidates see this with your counseling sessions.') }}</p></div></div>
                    <div class="form-grid">
                        <x-iw.field name="specialization" :label="__('Specialization')" required>
                            <input class="input @error('specialization') is-invalid @enderror" id="specialization" name="specialization" type="text" value="{{ old('specialization') }}" maxlength="255" placeholder="{{ __('e.g. Career counseling') }}" required>
                        </x-iw.field>
                        <x-iw.field name="experience_years" :label="__('Experience (years)')">
                            <input class="input @error('experience_years') is-invalid @enderror" id="experience_years" name="experience_years" type="number" value="{{ old('experience_years') }}" min="0" max="80">
                        </x-iw.field>
                        <x-iw.field class="span-2" name="bio" :label="__('About you')">
                            <textarea class="textarea @error('bio') is-invalid @enderror" id="bio" name="bio" rows="4" maxlength="5000" placeholder="{{ __('Your background and how you help people') }}">{{ old('bio') }}</textarea>
                        </x-iw.field>
                        <x-iw.field class="span-2" name="photo" :label="__('Photo')" :help="__('Optional. Max 2 MB.')">
                            <label class="photo-pick" for="photo">
                                <input class="sr-only" type="file" id="photo" name="photo" accept="image/*">
                                <img id="photoPreview" src="{{ asset('backend/image/default.png') }}" alt="">
                                <span id="photoName">{{ __('Click to choose a photo') }}</span>
                            </label>
                        </x-iw.field>
                    </div>
                </div>

                <div class="form-actions"><button class="btn btn-primary btn-lg" id="setupSubmit" type="submit">{{ __('Create my account') }}</button></div>
            </form>
        </div>
    </section>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection

@section('script')
    @include('frontend.auth.partials.same-password')
    <script>
        // show the chosen photo in the box
        document.getElementById('photo').addEventListener('change', function() {
            var file = this.files && this.files[0];
            document.getElementById('photoName').textContent = file ? file.name : @js(__('Click to choose a photo'));
            document.getElementById('photoPreview').src = file ? URL.createObjectURL(file) : @js(asset('backend/image/default.png'));
        });
        // no double submit
        document.getElementById('setupForm').addEventListener('submit', function() {
            var button = document.getElementById('setupSubmit');
            button.disabled = true;
            button.textContent = @js(__('Please wait...'));
        });
    </script>
@endsection
