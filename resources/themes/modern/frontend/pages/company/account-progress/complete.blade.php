@extends('frontend.layouts.native')
@section('title', __('setup_progress'))

@section('main')
    <section class="section--sm section--muted dash-wrap">
        <div class="container narrow">
            <div class="card">
                <x-iw.empty icon="bi-check2-all" class="empty-state--done" :title="__('congratulations_you_profile_is_complete')" :message="__('now_you_can_start_using_your_account_you_can_post_job_purchase_plan_for_upcoming_job_and_many_more_enjoy').'!'">
                    <div class="row mt-4">
                        <a class="btn btn-outline" href="{{ route('company.dashboard') }}">{{ __('view_dashboard') }}</a>
                        <a class="btn btn-primary" href="{{ route('company.job.create') }}">{{ __('post_job') }} <i class="bi bi-arrow-right"></i></a>
                    </div>
                </x-iw.empty>
            </div>
        </div>
    </section>
@endsection
