@extends('frontend.layouts.native')
@section('title', __('job_alert'))

@section('main')
    <x-iw.dash role="candidate" :title="__('job_alert')">
        <x-iw.notification-list :notifications="$notifications" role="candidate"><a class="btn btn-primary btn-sm" href="{{ route('website.job') }}">{{ __('browse_job') }}</a></x-iw.notification-list>
    </x-iw.dash>
@endsection
