@extends('frontend.layouts.native')

@section('title', '503')

@section('main')
    <x-iw.error-page code="503" :title="__('service_unavailable')" :image="$cms_setting?->page503_image">{{ __('something_went_wrong_it_look_like_the_server_is_unavailable_and_the_visitor_bot_or_human') }}</x-iw.error-page>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
