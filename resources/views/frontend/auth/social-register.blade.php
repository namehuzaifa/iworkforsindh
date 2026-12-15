{{--
    Someone new from Google: the details every account needs, as on the
    sign-up form. The email comes from Google (already confirmed there), so
    no code is emailed and no password is asked.
--}}
@extends('frontend.layouts.app')

@section('title')
    {{ __('Finish signing up') }}
@endsection

@section('main')
    <div class="row">
        <div class="auth-page2 order-1 order-lg-0">
            <div class="rt-spacer-50 rt-spacer-lg-0 rt-spacer-xs-0"></div>
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-xl-5 col-lg-6 col-md-12 tw-bg-white tw-relative tw-z-50">
                        <div class="auth-box2">
                            <form id="socialSignupForm" action="{{ route('social.register') }}" method="POST" class="rt-form">
                                @csrf
                                <h4 class="rt-mb-20">{{ __('Finish signing up') }}</h4>
                                <div class="social-signup-account rt-mb-24">
                                    <span class="social-signup-icon"><x-svg.google-icon /></span>
                                    <span>
                                        {{ __('Signed in with :provider as', ['provider' => $providerLabel]) }}
                                        <strong>{{ $social['email'] }}</strong>
                                    </span>
                                </div>
                                <p class="body-font-3 text-gray-600 rt-mb-24">
                                    {{ __('Add these details to create your account. You will not need a password: sign in with :provider next time.', ['provider' => $providerLabel]) }}
                                </p>

                                @error('email')
                                    <div class="alert alert-danger" role="alert">
                                        {{ $message }}
                                        <a href="{{ route('login') }}">{{ __('log_in') }}</a>
                                    </div>
                                @enderror

                                <div class="tw-bg-[#F1F2F4] tw-rounded-lg tw-mb-6 tw-p-3">
                                    <p class="tw-text-[#767F8C] tw-text-xs tw-font-medium tw-text-center tw-mb-2">
                                        {{ __('create_account_as_a') }}
                                    </p>
                                    <div class="switcher-container tw-px-0 tw-w-full tw-flex">
                                        <input id="social-role-candidate" class="switcher-toggle switcher-toggle-left tw-w-full"
                                            name="role" value="candidate" type="radio" @checked(old('role', 'candidate') === 'candidate')>
                                        <label for="social-role-candidate"
                                            class="switcher-button tw-w-full tw-rounded-tl-md tw-rounded-bl-md">
                                            <span><x-svg.candidate-profile-icon /></span>
                                            <span>{{ __('candidate') }}</span>
                                        </label>
                                        <input id="social-role-company" class="switcher-toggle tw-w-full" name="role"
                                            value="company" type="radio" @checked(old('role') === 'company')>
                                        <label for="social-role-company"
                                            class="switcher-button tw-w-full tw-rounded-tr-md tw-rounded-br-md">
                                            <span><x-svg.employer-profile-icon /></span>
                                            <span>{{ __('employer') }}</span>
                                        </label>
                                    </div>
                                    @error('role')
                                        <span class="text-danger d-block mt-1" role="alert">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div class="fromGroup rt-mb-15">
                                    <input name="name" id="name" value="{{ old('name', $social['name']) }}"
                                        class="field form-control @error('name') is-invalid @enderror" type="text"
                                        placeholder="{{ __('full_name') }}" aria-label="{{ __('full_name') }}">
                                    @error('name')
                                        <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                                {{-- a person's CNIC; an employer gives the NTN below instead --}}
                                <div class="fromGroup rt-mb-15" id="nic-group" @if (old('role') === 'company') hidden @endif>
                                    <input name="nic" id="nic" value="{{ old('nic') }}" data-mask="cnic"
                                        class="field form-control @error('nic') is-invalid @enderror" type="text"
                                        inputmode="numeric" maxlength="15" autocomplete="off"
                                        placeholder="{{ __('CNIC number e.g. 42101-1234567-1') }}"
                                        aria-label="{{ __('CNIC number') }}">
                                    @error('nic')
                                        <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                                <div class="fromGroup rt-mb-15" id="ntn-group" @if (old('role') !== 'company') hidden @endif>
                                    <input name="ntn" id="ntn" value="{{ old('ntn') }}" data-mask="ntn"
                                        class="field form-control @error('ntn') is-invalid @enderror" type="text"
                                        inputmode="numeric" maxlength="9" autocomplete="off"
                                        placeholder="{{ __('Company NTN e.g. 1234567-8') }}"
                                        aria-label="{{ __('Company NTN') }}">
                                    @error('ntn')
                                        <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>
                                <div class="fromGroup rt-mb-15">
                                    <input name="phone" id="phone" value="{{ old('phone') }}" data-mask="phone"
                                        class="field form-control @error('phone') is-invalid @enderror" type="tel"
                                        inputmode="numeric" maxlength="12" autocomplete="tel"
                                        placeholder="{{ __('Mobile number e.g. 0300-1234567') }}"
                                        aria-label="{{ __('Mobile number') }}">
                                    @error('phone')
                                        <span class="invalid-feedback" role="alert">{{ __($message) }}</span>
                                    @enderror
                                </div>

                                <div class="rt-mb-30">
                                    <div class="form-check from-chekbox-custom align-items-center">
                                        <input id="terms" name="terms" class="form-check-input" type="checkbox" value="1"
                                            @checked(old('terms')) required>
                                        <label class="form-check-label pointer text-gray-700 f-size-14" for="terms">
                                            {{ __('i_have_read_and_agree_with') }}
                                        </label>
                                        <a href="{{ url('terms-condition') }}" target="_blank"
                                            class="body-font-4 text-primary-500">{{ __('terms_of_service') }}</a>
                                    </div>
                                    @error('terms')
                                        <span class="text-danger d-block" role="alert">{{ $message }}</span>
                                    @enderror
                                </div>

                                <button id="socialSignupSubmit" type="submit" class="btn btn-primary d-block rt-mb-15">
                                    <span class="button-content-wrapper">
                                        <span class="button-icon align-icon-right"><x-svg.rightarrow-icon /></span>
                                        <span class="button-text">{{ __('create_account') }}</span>
                                    </span>
                                </button>
                                <p class="text-center body-font-4 text-gray-600 mb-0">
                                    <a href="{{ route('social.register.cancel') }}">{{ __('Use the sign-up form instead') }}</a>
                                </p>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('css')
    <style>
        .social-signup-account {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 14px;
            border: 1px solid #e4e5e8;
            border-radius: 8px;
            background: #f8f9fb;
            font-size: 14px;
            color: #474c54;
            word-break: break-all;
        }

        .social-signup-icon {
            flex: 0 0 auto;
            display: inline-flex;
        }

        input[type=radio].switcher-toggle + label:after {
            display: none !important;
        }

        input[type=radio].switcher-toggle:checked + label {
            background-color: #042852 !important;
            color: #ffffff !important;
        }

        input[type=radio].switcher-toggle:checked + label span,
        input[type=radio].switcher-toggle:checked + label span svg path {
            color: #ffffff !important;
            fill: #ffffff !important;
        }

        .switcher-button {
            z-index: 1;
        }
    </style>
@endsection

@section('script')
    <x-pk-id-mask />
    <script>
        $(function() {
            // employers give the company's NTN, everyone else a CNIC
            function toggleNtn() {
                var company = $('input[name="role"]:checked').val() === 'company';
                $('#ntn-group').prop('hidden', !company);
                $('#ntn').prop('disabled', !company);
                $('#nic-group').prop('hidden', company);
                $('#nic').prop('disabled', company);
            }

            toggleNtn();
            $('input[name="role"]').on('change', toggleNtn);
        });
    </script>
@endsection
