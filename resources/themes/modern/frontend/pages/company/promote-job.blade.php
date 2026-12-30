@extends('frontend.layouts.native')
@section('title', __('job_promote'))

@section('main')
    <section class="section--sm section--muted dash-wrap"><div class="container narrow">@include('frontend.pages.partials.promote-form')</div></section>
@endsection
