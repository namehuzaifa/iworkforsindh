@extends('frontend.layouts.native')

@php $meta = metaData('jobs'); @endphp
@section('title', $meta->title.' | '.ucfirst(strtolower(Route::current()->parameter('category'))))
@section('description', $meta->description)
@section('og:image', asset($meta->image))

@section('main')
    @include('frontend.pages.partials.job-listing')
@endsection
