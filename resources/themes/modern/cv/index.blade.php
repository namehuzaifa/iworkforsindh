@extends('frontend.layouts.native')

@section('title', __('AI Resume Maker'))
@section('description', __('Create ATS-optimized, professional resumes instantly for free, with 50+ international formats and styles.'))
@section('og:image', asset('frontend/assets/images/BannerNew.jpeg'))

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-learn.css') }}">
@endsection

@section('main')
    <section class="page-header page-header--compact">
        <div class="container">
            <x-iw.breadcrumb :current="__('AI Resume Maker')" />
            <x-iw.banner icon="bi-stars" :tag="__('AI Resume Maker')" new :title="__('Create Your Resume <span>with AI</span>')"
                :sub="__('50+ international formats & styles: create ATS-optimized, professional resumes instantly for free and increase your chances of getting hired.')"
                :stats="[['50+', __('Formats')], ['ATS', __('Optimized')], ['PDF', __('Download')]]" photo="resume.webp" position="92%" />

            <ul class="resume-features">
                <li class="card feature"><span class="icon-box"><i class="bi bi-globe2"></i></span><h2>{{ __('50+ International Formats & Styles') }}</h2></li>
                <li class="card feature"><span class="icon-box icon-box--green"><i class="bi bi-check2-square"></i></span><h2>{{ __('ATS-Friendly Templates') }}</h2></li>
                <li class="card feature"><span class="icon-box"><i class="bi bi-lightning-charge"></i></span><h2>{{ __('Fast & Easy Resume Building') }}</h2></li>
            </ul>
        </div>
    </section>

    {{-- The resume maker is its own app. A script saved in Admin > Settings > Custom CSS & JS sets its height: it looks for
         ".cvmaker_div iframe" and for the first iframe of the page, so keep the class and put no other iframe above it. --}}
    <section class="resume-tool">
        <div class="cvmaker_div">
            <iframe width="100%" height="3000px" src="https://iwork4sindh.com/public/CVBulider/index.html" title="{{ __('AI Resume Maker') }}"></iframe>
        </div>
    </section>
@endsection
