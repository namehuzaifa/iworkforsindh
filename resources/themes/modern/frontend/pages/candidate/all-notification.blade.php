@extends('frontend.layouts.native')
@section('title', __('all_notification'))

@section('main')
    <x-iw.dash role="candidate" :title="__('all_notifications')"><x-iw.notification-list :notifications="$notifications" role="candidate" /></x-iw.dash>
@endsection
