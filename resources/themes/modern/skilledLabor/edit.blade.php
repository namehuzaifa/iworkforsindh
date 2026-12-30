@extends('frontend.layouts.native')

@section('title', __('Edit Skilled Labour'))
@section('css')<link rel="stylesheet" href="{{ iw_asset('css/area-people.css') }}">@endsection

@section('main')
    <section class="page-header page-header--compact">
        <div class="container narrow">
            <x-iw.breadcrumb :current="$labor->name" :links="[[__('Skilled Labour'), route('skilled-labour.index')]]" />
            <h1>{{ __('Edit Skilled Labour') }}</h1>
        </div>
    </section>
    <section class="section--sm"><div class="container narrow">@include('skilledLabor.partials.form')</div></section>
@endsection

@section('script')
    @include('skilledLabor.partials.form-script')
@endsection
