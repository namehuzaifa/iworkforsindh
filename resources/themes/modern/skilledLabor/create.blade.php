@extends('frontend.layouts.native')

@section('title', __('Skilled Labour Registration Form'))
@section('css')<link rel="stylesheet" href="{{ iw_asset('css/area-people.css') }}">@endsection

@section('main')
    <section class="page-header page-header--compact">
        <div class="container narrow">
            <x-iw.breadcrumb :current="__('Add New Labor')" :links="[[__('Skilled Labour'), route('skilled-labour.index')]]" />
            <h1>{{ __('Skilled Labour Registration Form') }}</h1>
        </div>
    </section>
    <section class="section--sm"><div class="container narrow">@include('skilledLabor.partials.form', ['labor' => null])</div></section>
@endsection

@section('script')
    @include('skilledLabor.partials.form-script')
@endsection
