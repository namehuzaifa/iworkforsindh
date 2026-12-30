@extends('frontend.layouts.native')

@php $invalid = fn ($name) => $errors->has($name) ? 'is-invalid' : ''; @endphp

@section('title', __('Edit Rider'))
@section('css')<link rel="stylesheet" href="{{ iw_asset('css/area-people.css') }}">@endsection

@section('main')
    <section class="page-header page-header--compact">
        <div class="container narrow">
            <x-iw.breadcrumb :current="__('Edit Rider')" :links="[[__('Skilled Labour'), route('skilled-labour.index')]]" />
            <h1>{{ __('Edit Rider') }}</h1>
        </div>
    </section>
    <section class="section--sm">
        <div class="container narrow">
            <form action="{{ route('rider.update', $rider->id) }}" method="POST" data-busy-submit>
                @csrf
                @method('PUT')
                <div class="card form-section">
                    <div class="form-section__head"><span class="icon-box"><i class="bi bi-person"></i></span><div><h2>{{ __('Personal Information') }}</h2><p>{{ __('Please fill all required fields') }}</p></div></div>
                    <div class="form-grid">
                        <x-iw.field name="name" :label="__('name')" required>
                            <input class="input {{ $invalid('name') }}" type="text" id="name" name="name" value="{{ old('name', $rider->name) }}" maxlength="255" required>
                        </x-iw.field>
                        <x-iw.field name="email" :label="__('email')" required>
                            <input class="input {{ $invalid('email') }}" type="email" id="email" name="email" value="{{ old('email', $rider->email) }}" required>
                        </x-iw.field>
                        <x-iw.field name="nic" :label="__('CNIC')" required>
                            <input class="input {{ $invalid('nic') }}" type="text" id="nic" name="nic" value="{{ old('nic', $rider->nic) }}" placeholder="XXXXX-XXXXXXX-X" inputmode="numeric" data-cnic required>
                        </x-iw.field>
                        <x-iw.field name="phone" :label="__('phone_number')" required>
                            <input class="input {{ $invalid('phone') }}" type="tel" id="phone" name="phone" value="{{ old('phone', $rider->phone) }}" inputmode="numeric" data-digits="11" required>
                        </x-iw.field>
                    </div>
                </div>
                <div class="form-actions">
                    <a class="btn btn-outline" href="{{ route('skilled-labour.index') }}">{{ __('cancel') }}</a>
                    <button class="btn btn-primary" type="submit">{{ __('update') }}</button>
                </div>
            </form>
        </div>
    </section>
@endsection

@section('script')
    @include('skilledLabor.partials.form-script')
@endsection
