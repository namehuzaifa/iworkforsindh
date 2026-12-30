@extends('frontend.layouts.native')

@php $meta = metaData('terms-condition'); @endphp

@section('title', $meta->title)
@section('description', $meta->description)
@section('og:image', asset($meta->image))

@section('main')
    <x-iw.legal :title="__('terms_conditions')">{!! $terms_page ?: $termscondition->terms_page !!}</x-iw.legal>
    @include('frontend.partials.newsletter')
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
