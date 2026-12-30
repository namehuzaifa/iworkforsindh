@extends('frontend.layouts.native')

@section('title', '404')

@section('main')
    <x-iw.error-page code="404" :title="__('opps_page_not_found')" :image="$cms_setting?->page404_image">{{ __('something_went_wrong_its_look_like_the_link_is_broken_or_the_page_is_removed') }}</x-iw.error-page>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
