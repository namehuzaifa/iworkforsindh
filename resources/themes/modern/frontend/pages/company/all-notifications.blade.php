@extends('frontend.layouts.native')
@section('title', __('all_notifications'))

@section('main')
    <x-iw.dash role="company" :title="__('all_notifications')"><x-iw.notification-list :notifications="$notifications" role="company" /></x-iw.dash>
@endsection
