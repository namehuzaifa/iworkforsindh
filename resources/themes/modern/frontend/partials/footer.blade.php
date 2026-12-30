@php
    $links = config('themes.links');
    $role = auth('user')->user()?->role;
    $footerPages = $custom_pages->where('show_footer', 1);
    $socials = array_filter([
        'facebook' => $cms_setting?->footer_facebook_link,
        'instagram' => $cms_setting?->footer_instagram_link,
        'twitter-x' => $cms_setting?->footer_twitter_link,
        'tiktok' => $cms_setting?->footer_tiktok_link,
        'youtube' => $cms_setting?->footer_youtube_link,
        'whatsapp' => $links['whatsapp'],
    ]);
    $columns = [
        [__('company'), 1, array_filter([
            [route('website.about'), __('about')],
            [route('website.contact'), __('contact')],
        ])],
        [__('candidate'), 2, array_filter([
            [route('website.job'), __('browse_jobs')],
            $role !== 'candidate' ? [route('website.candidate'), __('browse_candidates')] : null,
            [route('candidate.dashboard'), __('candidate_dashboard')],
            [route('candidate.bookmark'), __('saved_jobs')],
        ])],
        [__('employer'), 3, array_filter([
            [route('company.job.create'), __('post_a_job')],
            $role !== 'company' ? [route('website.company'), __('browse_employers')] : null,
            [route('company.dashboard'), __('employers_dashboard')],
            [route('company.myjob'), __('applications')],
        ])],
        [__('support'), 4, [
            [route('website.faq'), __('faq')],
            [route('website.privacyPolicy'), __('privacy_policy')],
            [route('website.termsCondition'), __('terms_condition')],
        ]],
    ];
@endphp

{{-- a <div>, not <footer>: custom CSS written for the classic design pins every <footer> on phones --}}
<div class="site-footer" role="contentinfo">
    <div class="container footer-top">
        <div class="footer-brand">
            <img src="{{ iw_asset('images/logo-wordmark.png') }}" alt="{{ config('app.name') }}" loading="lazy">
            <p>{{ __('footer_description') }}</p>
            @if ($cms_setting?->footer_phone_no)
                <div class="footer-contact">
                    <a href="tel:{{ $cms_setting->footer_phone_no }}"><i class="bi bi-telephone"></i>{{ __('call_now') }}: {{ $cms_setting->footer_phone_no }}</a>
                </div>
            @endif
            <div class="socials">
                @foreach ($socials as $name => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ Str::headline($name) }}"><i class="bi bi-{{ $name }}"></i></a>
                @endforeach
            </div>
        </div>
        @foreach ($columns as [$title, $position, $items])
            <div class="footer-col">
                <h3>{{ $title }}</h3>
                <ul>
                    @foreach ($items as [$url, $label])
                        <li><a href="{{ $url }}">{{ $label }}</a></li>
                    @endforeach
                    @foreach ($footerPages->where('footer_column_position', $position) as $page)
                        <li><a href="{{ route('showCustomPage', $page->slug) }}">{{ $page->title }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
    <div class="footer-bottom">
        <div class="container">
            <span><x-website.footer-copyright /></span>
            <x-iw.store-badges />
        </div>
    </div>
</div>

<a class="wa-float" href="{{ $links['whatsapp'] }}" target="_blank" rel="noopener" aria-label="{{ __('Chat on WhatsApp') }}"><i class="bi bi-whatsapp"></i></a>
