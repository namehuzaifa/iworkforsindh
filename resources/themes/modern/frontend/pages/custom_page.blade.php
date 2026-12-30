@extends('frontend.layouts.native')

{{-- A page the admin made (Admin > Pages) --}}
@section('title', $page->title)
@section('description', $page->meta_description)
@section('og:image', asset($page->meta_image))

@section('main')
    <x-iw.legal :title="$page->title">{!! $page->content !!}</x-iw.legal>
    @include('frontend.partials.newsletter')
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
