@extends('frontend.layouts.native')

@php
    $meta = metaData('contact');
    $phone = $cms_setting?->footer_phone_no;
@endphp

@section('title', $meta->title)
@section('description', $meta->description)
@section('og:image', asset($meta->image))

@section('main')
    <section class="page-header">
        <div class="container">
            <x-iw.breadcrumb :current="__('contact')" />
            <h1>{{ __('Contact Us') }}</h1>
            <p>{{ __('We value your opinions — reach out with questions, feedback or suggestions.') }}</p>
        </div>
    </section>

    <section class="section">
        <div class="container split split--top">
            <div>
                <div class="eyebrow">{{ __('contact_title') }}</div>
                <h2>{{ __('we_care_about_customer_services') }}</h2>
                <p>{{ __('want_to_chat_We_love_to_hear_from_you_get_in_touch_with_our_customer_success_team_to_inquire_rates_or_just_say_hello') }}</p>
                <div class="contact-tiles mt-8">
                    @if ($setting->email)
                        <a class="card card-hover contact-tile" href="mailto:{{ $setting->email }}"><div class="icon-box"><i class="bi bi-envelope"></i></div><div><strong>{{ __('email_support') }}</strong><span>{{ $setting->email }}</span></div></a>
                    @endif
                    @if ($phone)
                        <a class="card card-hover contact-tile" href="tel:{{ $phone }}"><div class="icon-box"><i class="bi bi-telephone"></i></div><div><strong>{{ __('Call us') }}</strong><span>{{ $phone }}</span></div></a>
                    @endif
                    <a class="card card-hover contact-tile" href="{{ config('themes.links.whatsapp') }}" target="_blank" rel="noopener"><div class="icon-box icon-box--green"><i class="bi bi-whatsapp"></i></div><div><strong>WhatsApp</strong><span>{{ __('Chat with us') }}</span></div></a>
                    <div class="card contact-tile"><div class="icon-box"><i class="bi bi-bank"></i></div><div><strong>{{ __('Information Department') }}</strong><span>{{ __('Government of Sindh') }}</span></div></div>
                </div>
            </div>

            <div class="card form-section">
                <div class="form-section__head"><span class="icon-box"><i class="bi bi-envelope"></i></span><div><h2>{{ __('get_in_touch') }}</h2></div></div>
                {{-- the limits are the ones ContactController checks; it shows its own errors as a message at the top --}}
                <form class="form-stack" action="{{ route('module.contact.store') }}" method="POST" data-busy-submit>
                    @csrf
                    <div class="form-grid">
                        <x-iw.field name="name" :label="__('name')" required>
                            <input class="input @error('name') is-invalid @enderror" id="name" name="name" type="text" value="{{ old('name') }}" minlength="3" autocomplete="name" required>
                        </x-iw.field>
                        <x-iw.field name="email" :label="__('email')" required>
                            <input class="input @error('email') is-invalid @enderror" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                        </x-iw.field>
                    </div>
                    <x-iw.field name="subject" :label="__('subjects')" required>
                        <input class="input @error('subject') is-invalid @enderror" id="subject" name="subject" type="text" value="{{ old('subject') }}" minlength="5" required>
                    </x-iw.field>
                    <x-iw.field name="message" :label="__('message')" required>
                        <textarea class="textarea @error('message') is-invalid @enderror" id="message" name="message" rows="6" minlength="10" required>{{ old('message') }}</textarea>
                    </x-iw.field>
                    <x-iw.captcha />
                    <button class="btn btn-primary btn-lg" id="submitButton" type="submit">{{ __('send_message') }} <i class="bi bi-send"></i></button>
                </form>
            </div>
        </div>
    </section>

    @include('frontend.partials.newsletter')
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
