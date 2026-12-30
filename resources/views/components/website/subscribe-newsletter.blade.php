{{-- The email form was taken off the website; the figures and the error messages for forms stay --}}
<div class="rt-site-footer bg-gray-900 dark-footer">
    <div class="footer-cta">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="row">
                        <div class="col-md-4 col-sm-4   text-center rt-mb-20">
                            <div class="f-size-24 ft-wt-5 text-gray-10"><span
                                    class="counter">{{ livejob() }}</span></div>
                            <span class="text-gray-500 f-size-16">{{ __('live_job') }}</span>
                        </div>
                        <div class="col-md-4 col-sm-4   text-center rt-mb-20">
                            <div class="f-size-24 ft-wt-5 text-gray-10"><span
                                    class="counter">{{ companies() }}</span></div>
                            <span class="text-gray-500 f-size-16">{{ __('companies') }}</span>
                        </div>
                        <div class="col-md-4 col-sm-4  text-center rt-mb-20">
                            <div class="f-size-24 ft-wt-5 text-gray-10"><span
                                    class="counter">{{ candidate() }}</span></div>
                            <span class="text-gray-500 f-size-16">{{ __('candidates') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@section('frontend_scripts')
    <x-website.toast-errors />
@endsection
