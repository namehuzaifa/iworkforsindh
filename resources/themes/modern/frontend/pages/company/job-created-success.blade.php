@extends('frontend.layouts.native')
@section('title', __('your_job_creation_is_complete'))

@section('main')
    <section class="section--sm section--muted dash-wrap">
        <div class="container narrow stack">
            <div class="card">
                <x-iw.empty icon="bi-check-lg" class="empty-state--done" :title="__('congratulation').', '.__('your_job_creation_is_complete')" :message="__('you_can_manage_your_form_my_jobs_section_in_your_dashboard')">
                    <a class="btn btn-outline btn-sm" href="{{ route('company.myjob') }}">{{ __('view_jobs') }} <i class="bi bi-arrow-right"></i></a>
                </x-iw.empty>
            </div>
            @include('frontend.pages.partials.promote-form')
        </div>
    </section>
@endsection
