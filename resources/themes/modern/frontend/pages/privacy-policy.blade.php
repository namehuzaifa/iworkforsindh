@extends('frontend.layouts.native')

@section('title', __('privacy_policy'))

@section('main')
    <x-iw.legal :title="__('privacy_policy')">{!! $privacy_page ?: $privacy_page_default->privary_page !!}</x-iw.legal>
    @include('frontend.partials.newsletter')
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
