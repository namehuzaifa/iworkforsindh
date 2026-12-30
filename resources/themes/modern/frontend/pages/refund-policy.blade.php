@extends('frontend.layouts.native')

@section('title', __('refund_policy'))

@section('main')
    <x-iw.legal :title="__('refund_policy')">{!! $page ?: $page_default->refund_page !!}</x-iw.legal>
    @include('frontend.partials.newsletter')
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
