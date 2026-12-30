@extends('frontend.layouts.native')

@section('title', __('Reschedule Booking').' - '.$session->title)

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-learn.css') }}">
@endsection

@section('main')
    <section class="section--sm dash-wrap">
        <div class="container dash">
            <x-iw.candidate-nav />
            <div>
                <x-iw.breadcrumb :current="__('Reschedule')" :links="[[__('My Bookings'), route('candidate.counseling.bookings')]]" />
                <div class="dash__head"><div><h1>{{ __('Reschedule Booking') }}</h1><p>{{ $session->title }}</p></div></div>
                <div class="booking">
                    <div class="card">
                        <h2 class="card-title">{{ __('Current Booking Details') }}</h2>
                        <div class="info-list booking__now">
                            <div><i class="bi bi-chat-square-heart"></i><div><small>{{ __('Session') }}</small><strong>{{ $session->title }}</strong></div></div>
                            <div><i class="bi bi-calendar-event"></i><div><small>{{ __('Date') }}</small><strong>{{ $booking->booking_date->format('d M, Y (l)') }}</strong></div></div>
                            <div><i class="bi bi-clock"></i><div><small>{{ __('Time') }}</small><strong>{{ \Carbon\Carbon::parse($booking->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($booking->end_time)->format('h:i A') }}</strong></div></div>
                        </div>
                        <h2 class="card-title">{{ __('Available Days') }}</h2>
                        <x-iw.session-days :schedules="$session->schedules" />
                    </div>
                    <div class="card">
                        <h2 class="card-title"><i class="bi bi-calendar-plus"></i> {{ __('Select New Slot') }}</h2>
                        <x-iw.slot-picker :session="$session" :days="$availableDays" :booking="$booking" :action="route('candidate.counseling.booking.update', $booking)"
                            :submit="__('Confirm Reschedule')" :date-label="__('Select a New Date')" :notes-label="__('Update Notes (optional)')" />
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
