@extends('frontend.layouts.app')

@section('title', __('Session Bookings') . ' - ' . $session->title)

@section('css')
    <x-website.counseling-list-style />
@endsection

@section('main')
    <div class="dashboard-wrapper">
        <div class="container">
            <div class="row">
                <x-website.counselor.sidebar />
                <div class="col-lg-9">
                    <div class="dashboard-right tw-ps-0 lg:tw-ps-5">
                        <div class="dashboard-right-header">
                            <div class="left-text">
                                <h5>{{ __('Bookings') }}: {{ $session->title }}</h5>
                                <p class="m-0">{{ __('View who has booked this counseling session') }}</p>
                            </div>
                            <span class="sidebar-open-nav">
                                <i class="ph-list"></i>
                            </span>
                        </div>

                        <div class="tw-mb-3">
                            <a href="{{ route('counselor.counseling.index') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="ph-arrow-left tw-mr-1"></i> {{ __('Back to Sessions') }}
                            </a>
                        </div>

                        <div class="db-job-card-table cb-list">
                            <table>
                                <thead>
                                    <tr>
                                        <th>{{ __('Candidate') }}</th>
                                        <th>{{ __('Date & Time') }}</th>
                                        <th class="d-none d-md-table-cell">{{ __('Status') }}</th>
                                        <th>{{ __('Notes') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @if($bookings->count() > 0)
                                        @foreach($bookings as $booking)
                                            <tr>
                                                <td>
                                                    <div class="tw-flex tw-items-center tw-gap-2">
                                                        <img src="{{ $booking->candidate->user->image_url }}" alt=""
                                                            class="tw-w-8 tw-h-8 tw-rounded-full tw-object-cover">
                                                        <div>
                                                            <span
                                                                class="tw-font-medium">{{ $booking->candidate->user->name }}</span>
                                                            <br>
                                                            <small
                                                                class="tw-text-gray-500">{{ $booking->candidate->user->email }}</small>
                                                            <div class="d-md-none tw-mt-2" style="white-space: normal;">
                                                                <x-website.counseling-status :booking="$booking" />
                                                                @if ($booking->review)
                                                                    <x-website.counseling-stars :review="$booking->review" />
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span
                                                        class="tw-font-medium">{{ $booking->booking_date->format('d M, Y') }}</span>
                                                    <br>
                                                    <small
                                                        class="tw-text-gray-500">{{ $booking->booking_date->format('l') }}</small>
                                                    <br>
                                                    <small>
                                                        {{ \Carbon\Carbon::parse($booking->start_time)->format('h:i A') }} -
                                                        {{ \Carbon\Carbon::parse($booking->end_time)->format('h:i A') }}
                                                    </small>
                                                </td>
                                                <td class="d-none d-md-table-cell">
                                                    <x-website.counseling-status :booking="$booking" />
                                                    @if ($booking->review)
                                                        <x-website.counseling-stars :review="$booking->review" />
                                                    @endif
                                                </td>
                                                <td style="white-space: normal;">
                                                    <small>{{ $booking->notes ?? '-' }}</small>
                                                </td>
                                            </tr>
                                            @include('frontend.pages.counselor.counseling.partials.booking-actions', ['columns' => 4])
                                        @endforeach
                                    @else
                                        <tr>
                                            <td colspan="4" class="text-center">
                                                <x-svg.not-found-icon />
                                                <p class="mt-4">{{ __('No bookings yet for this session') }}</p>
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="dashboard-footer text-center body-font-4 text-gray-500">
            <x-website.footer-copyright />
        </div>
    </div>
@endsection
