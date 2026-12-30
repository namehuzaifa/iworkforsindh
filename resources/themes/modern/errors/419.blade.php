@extends('frontend.layouts.native')

@section('title', '419')

@section('main')
    <x-iw.error-page code="419" :title="__('page_expired')" icon="bi-hourglass-split">{{ __('sorry_your_session_has_expired_please_refresh_and_try_again') }}</x-iw.error-page>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
