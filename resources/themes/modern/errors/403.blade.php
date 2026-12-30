@extends('frontend.layouts.native')

@section('title', '403')

@section('main')
    <x-iw.error-page code="403" :title="__('forbidden')" :image="$cms_setting?->page403_image">{{ __('something_went_wrong_it_look_like_you_dont_have_access') }}</x-iw.error-page>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
