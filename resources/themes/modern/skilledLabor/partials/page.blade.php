@extends('frontend.layouts.native')

@section('title', $labor->name.' - '.__('Skilled Labour'))
@section('description', Str::limit(collect([$labor->profession?->name, $labor->work_location, $labor->description])->filter()->implode(' · '), 160))
@section('css')<link rel="stylesheet" href="{{ iw_asset('css/area-people.css') }}">@endsection

@section('main')
    <section class="page-header page-header--compact">
        <div class="container">
            <x-iw.breadcrumb :current="$labor->name" :links="[[__('Skilled Labour'), route('skilled-labour.index')]]" />
        </div>
    </section>
    <section class="section--sm">
        <div class="container"><div class="card">@include('skilledLabor.partials.details')</div></div>
    </section>
@endsection

@section('script')
    @include('skilledLabor.partials.details-script')
@endsection
