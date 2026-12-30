@extends('frontend.layouts.native')

@section('title', '500')

@section('main')
    <x-iw.error-page code="500" :title="__('internal_server_error')" :image="$cms_setting?->page500_image">{{ __('something_went_wrong_it_look_like_the_internal_server_has_some_errors') }}</x-iw.error-page>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
