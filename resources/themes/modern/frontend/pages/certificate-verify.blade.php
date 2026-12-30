@extends('frontend.layouts.native')

@section('title', __('Certificate Verification'))

@section('main')
    <section class="page-header">
        <div class="container">
            <x-iw.breadcrumb :current="__('Certificate Verification')" />
            <h1>{{ $certificate ? __('Certificate Verified Successfully') : __('Verification Failed') }}</h1>
            <p>{{ $certificate ? __('This certificate is authentic and issued by iWork4Sindh') : __('This certificate could not be verified') }}</p>
        </div>
    </section>

    <section class="section--sm">
        @if ($certificate)
            <div class="container certificate-page">
                <div class="card">
                    <div class="certificate-page__status">
                        <span class="icon-box icon-box--green"><i class="bi bi-patch-check-fill"></i></span>
                        <div><strong>{{ __('Status') }}</strong><span class="badge badge-green"><i class="bi bi-check-circle-fill"></i>{{ __('Active & Authentic') }}</span></div>
                    </div>
                    <div class="info-list">
                        @foreach ([
                            ['bi-hash', __('Certificate No.'), $certificate->certificate_number],
                            ['bi-person', __('Recipient Name'), $certificate->first_name.' '.$certificate->last_name],
                            ['bi-book', __('Course Name'), $certificate->course_name],
                            ['bi-clock', __('Duration'), $certificate->duration],
                            ['bi-calendar-event', __('Issue Date'), $certificate->certificate_date?->format('d F, Y') ?? '-'],
                        ] as [$icon, $label, $value])
                            <div><i class="bi {{ $icon }}"></i><div><small>{{ $label }}</small><strong>{{ $value }}</strong></div></div>
                        @endforeach
                    </div>
                </div>

                {{-- the document itself: the same markup and styles as the certificate that is issued --}}
                <div>
                    <h2 class="certificate-page__title">{{ __('Official Certificate Document') }}</h2>
                <div class="certificate-wrapper">
                    <div class="certificate-card" id="certificateCard">
                        <div class="border-layer"></div>
                        <div class="cert-content-inner">
                            <div class="cert-meta-row">
                                <span class="meta-left">IWORK4SINDH/IT/CERT/2026</span>
                                <span class="meta-right">No. {{ $certificate->certificate_number }}</span>
                            </div>
                            <div class="cert-authority-header">
                                <img src="{{ asset('Certificate-Generator/assets/Logo.png') }}" alt="iWork4Sindh Logo" class="cert-agency-logo" />
                                <div class="cert-vertical-divider"></div>
                                <div class="cert-agency-text">
                                    <h2 class="agency-title">Government Job Portal</h2>
                                    <div class="agency-subtitle">GOVERNMENT OF SINDH</div>
                                </div>
                            </div>
                            <div class="cert-divider-line"></div>
                            <div class="cert-title-section">
                                <span class="grant-title">GRANT OF CERTIFICATE TO</span>
                            </div>
                            <div class="cert-recipient-name">
                                <span id="nameDisplay">{{ $certificate->first_name }} {{ $certificate->last_name }}</span>
                            </div>
                            <div class="cert-subtitle-section">
                                <span class="sub-licence">UNDER THE SINDH DIGITAL INITIATIVE SCHEME, 2026</span>
                            </div>
                            <div class="cert-body-paragraphs">
                                <p class="body-intro">
                                    Whereas it has been proved to the satisfaction of the iWork4Sindh Governing Council that the candidate named above has successfully completed all necessary training, assignments, and examinations for the professional certification course:
                                </p>
                                <div class="course-focus-box">
                                    <span class="course-title" id="courseDisplay">{{ $certificate->course_name }}</span>
                                    <span class="course-duration-lbl">with a total duration of</span>
                                    <span class="course-duration" id="durationDisplay">{{ $certificate->duration }}</span>
                                </div>
                                <p class="body-declaration">
                                    "To empower the youth of Sindh with market-oriented technical capabilities, fostering sustainable digital livelihoods, entrepreneurship, and public service excellence."
                                </p>
                                <p class="body-conclusion">
                                    Now, therefore, in recognition of the achievements and competency demonstrated, the Governing Body is pleased to award this Certificate of Completion.
                                </p>
                                <p class="cert-date-line">Given under my hand at Karachi this <span class="cert-date" id="dateDisplay">{{ $certificate->certificate_date?->format('jS \d\a\y \o\f F, Y') }}</span>.</p>
                            </div>
                            <div class="cert-footer-row">
                                <div class="foil-seal-wrapper">
                                    <div class="golden-seal">
                                        <svg viewBox="0 0 100 100" class="seal-svg">
                                            <defs>
                                                <path id="textPathTop" d="M 15.5 50 A 34.5 34.5 0 0 1 84.5 50" fill="none" />
                                                <path id="textPathBottom" d="M 84.5 50 A 34.5 34.5 0 0 1 15.5 50" fill="none" />
                                            </defs>
                                            <circle cx="50" cy="50" r="41" stroke="#8a5600" stroke-width="1.2" fill="none" />
                                            <circle cx="50" cy="50" r="38" stroke="#8a5600" stroke-width="0.8" stroke-dasharray="2 1.5" fill="none" />
                                            <circle cx="50" cy="50" r="28" stroke="#8a5600" stroke-width="1" fill="none" />
                                            <text font-family="'Cinzel', serif" font-size="6.2" font-weight="900" fill="#301500" letter-spacing="0.2">
                                                <textPath href="#textPathTop" startOffset="50%" text-anchor="middle">SINDH INFORMATION</textPath>
                                            </text>
                                            <text font-family="'Cinzel', serif" font-size="6.2" font-weight="900" fill="#301500" letter-spacing="0.2">
                                                <textPath href="#textPathBottom" startOffset="50%" text-anchor="middle">DEPARTMENT</textPath>
                                            </text>
                                            <text x="50" y="46" font-family="'Cinzel', serif" font-size="5" font-weight="bold" fill="#301500" text-anchor="middle">★ ★ ★</text>
                                            <text x="50" y="54" font-family="'Outfit', sans-serif" font-size="5" font-weight="900" fill="#4a2700" text-anchor="middle" letter-spacing="0.5">IWORK4SINDH</text>
                                            <text x="50" y="62" font-family="'Cinzel', serif" font-size="5" font-weight="bold" fill="#301500" text-anchor="middle">★ ★ ★</text>
                                        </svg>
                                    </div>
                                </div>
                                <div class="verification-wrapper">
                                    <div class="signature-section">
                                        <div class="signature-line-box"><span class="signature-img-placeholder">Moaawiz Malik</span></div>
                                        <span class="sig-title">Program Director</span>
                                        <span class="sig-dept">iWork4Sindh</span>
                                    </div>
                                    <div class="qr-code-section">
                                        <div id="verify-page-qrcode"></div>
                                        <span class="qr-verify-label">Scan to Verify</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                </div>
            </div>
        @else
            <div class="container narrow certificate-missing">
                <div class="card">
                    <span class="badge badge-danger">{{ __('CERT NOT FOUND') }}</span>
                    <p>{{ __('The certificate you are trying to verify does not exist in our records, has been revoked, or the verification link is invalid.') }}</p>
                    <h2>{{ __('Possible reasons') }}</h2>
                    <div class="prose">
                        <ul>
                            <li>{{ __('The QR code may be damaged or altered') }}</li>
                            <li>{{ __('The certificate link has expired or been revoked') }}</li>
                            <li>{{ __('The URL was typed incorrectly') }}</li>
                        </ul>
                    </div>
                </div>
                <div class="card">
                    <h2>{{ __('Verify Manually') }}</h2>
                    <p>{{ __('Enter your certificate number (e.g. A00000) to verify') }}</p>
                    <form class="form-stack" id="manualVerifyForm" action="" method="GET">
                        <div class="input-icon"><i class="bi bi-search"></i><input class="input" id="certNumberInput" type="text" placeholder="{{ __('Enter Certificate No.') }}" aria-label="{{ __('Certificate No.') }}" required></div>
                        <button class="btn btn-primary btn-block" type="submit">{{ __('Verify') }} <i class="bi bi-arrow-right"></i></button>
                    </form>
                    <div class="certificate-missing__links">
                        <a class="btn btn-outline btn-sm" href="{{ route('website.home') }}"><i class="bi bi-house"></i>{{ __('Go to Homepage') }}</a>
                        <a class="btn btn-ghost btn-sm" href="mailto:support@iwork4sindh.com"><i class="bi bi-envelope"></i>{{ __('Contact Support') }}</a>
                    </div>
                </div>
            </div>
        @endif
    </section>
@endsection

@section('css')
    @if ($certificate)
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Great+Vibes&family=Pinyon+Script&family=Alex+Brush&family=Cinzel:wght@500;700;800&family=Lora:ital,wght@0,400;0,600;1,400&family=Outfit:wght@300;400;600&display=swap">
        <link rel="stylesheet" href="{{ asset('Certificate-Generator/extra.css') }}">
    @endif
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection

@section('script')
    @if ($certificate)
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script>
            // qrcodejs draws a canvas and then shows it as an image
            new QRCode(document.getElementById('verify-page-qrcode'), {
                text: @js($certificate->verify_url),
                width: 128,
                height: 128,
                colorDark: '#0d47a1',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.L
            });
        </script>
    @else
        <script>
            document.getElementById('manualVerifyForm').addEventListener('submit', function(e) {
                e.preventDefault();
                var number = document.getElementById('certNumberInput').value.trim();
                if (number) window.location.href = @js(url('/certificate/verify')) + '/' + encodeURIComponent(number);
            });
        </script>
    @endif
@endsection
