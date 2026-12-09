<div class="col-lg-3">
    <div class="d-sidebar">
        <h3 class="tw-mb-3">{{ __('candidate_dashboard') }}</h3>
        <ul class="sidebar-menu">
            <li>
                <a class="{{ request()->routeIs('candidate.dashboard') ? 'active' : '' }}"
                    href="{{ route('candidate.dashboard') }}">
                    <span class="button-content-wrapper ">
                        <span class="button-icon align-icon-left tw-flex tw-items-center">
                            <i class="ph-stack"></i>
                        </span>
                        <span class="button-text">
                            {{ __('overview') }}
                        </span>
                    </span>
                </a>
            </li>
            <li>
                <a class="sl-new-item {{ request()->routeIs('candidate.skilled-labour.*') ? 'active' : '' }}"
                    href="{{ route('candidate.skilled-labour.show') }}">
                    <span class="button-content-wrapper ">
                        <span class="button-icon align-icon-left tw-flex tw-items-center">
                            <i class="ph-wrench"></i>
                        </span>
                        <span class="button-text">
                            {{ __('List as Skilled Labour') }}
                        </span>
                        <span class="sl-new-badge">{{ __('NEW') }}</span>
                    </span>
                </a>
            </li>
            <li>
                <a class="{{ request()->routeIs('candidate.appliedjob') ? 'active' : '' }}"
                    href="{{ route('candidate.appliedjob') }}">
                    <span class="button-content-wrapper ">
                        <span class="button-icon align-icon-left tw-flex tw-items-center">
                            <i class="ph-suitcase-simple"></i>
                        </span>
                        <span class="button-text">
                            {{ __('applied_jobs') }}
                        </span>
                    </span>
                </a>
            </li>
            <li>
                <a class="{{ request()->routeIs('candidate.bookmark') ? 'active' : '' }}"
                    href="{{ route('candidate.bookmark') }}">
                    <span class="button-content-wrapper ">
                        <span class="button-icon align-icon-left tw-flex tw-items-center">
                            <i class="ph-bookmark-simple"></i>
                        </span>
                        <span class="button-text">
                            {{ __('favorite_jobs') }}
                        </span>
                    </span>
                </a>
            </li>
            <li>
                <a class="{{ request()->routeIs('candidate.job.alerts') ? 'active' : '' }}"
                    href="{{ route('candidate.job.alerts') }}">
                    <span class="button-content-wrapper ">
                        <span class="button-icon align-icon-left tw-flex tw-items-center">
                            <i class="ph-bell-ringing"></i>
                        </span>
                        <span class="button-text">
                            {{ __('job_alert') }}
                        </span>
                    </span>
                </a>
            </li>
            <li>
                <a class="sl-new-item {{ request()->routeIs('counseling.sessions') ? 'active' : '' }}"
                    href="{{ route('counseling.sessions') }}">
                    <span class="button-content-wrapper ">
                        <span class="button-icon align-icon-left tw-flex tw-items-center">
                            <i class="ph-magnifying-glass"></i>
                        </span>
                        <span class="button-text">
                            {{ __('Browse Counseling') }}
                        </span>
                        <span class="sl-new-badge">{{ __('NEW') }}</span>
                    </span>
                </a>
            </li>
            <li>
                <a class="{{ request()->routeIs('candidate.counseling.bookings') ? 'active' : '' }}"
                    href="{{ route('candidate.counseling.bookings') }}">
                    <span class="button-content-wrapper ">
                        <span class="button-icon align-icon-left tw-flex tw-items-center">
                            <i class="ph-video-camera"></i>
                        </span>
                        <span class="button-text">
                            {{ __('Counseling Bookings') }}
                        </span>
                    </span>
                </a>
            </li>
            <li>
                <a href="{{ route('candidate.messages') }}" class="{{ linkActive('candidate.messages') }}">
                    <span class="button-content-wrapper tw-items-center">
                        <span class="button-icon align-icon-left tw-flex tw-items-center">
                            <i class="ph-chat"></i>
                        </span>
                        <span class="button-text">
                            {{ __('Message') }}
                        </span>
                    </span>
                </a>
            </li>
            <li>
                <a class="{{ request()->routeIs('candidate.setting') ? 'active' : '' }}"
                    href="{{ route('candidate.setting') }}">
                    <span class="button-content-wrapper ">
                        <span class="button-icon align-icon-left tw-flex tw-items-center">
                            <i class="ph-gear"></i>
                        </span>
                        <span class="button-text">
                            {{ __('settings') }}
                        </span>
                    </span>
                </a>
            </li>
            <li>
                <a class="{{ request()->routeIs('logout') ? 'active' : '' }}" href="{{ route('logout') }}"
                    onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <span class="button-content-wrapper ">
                        <span class="button-icon align-icon-left tw-flex tw-items-center">
                            <i class="ph-sign-out"></i>
                        </span>
                        <span class="button-text">
                            {{ __('log_out') }}
                        </span>
                    </span>
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </li>
        </ul>
    </div>

    <style>
        /* "NEW" badge for a newly introduced menu item */
        .sl-new-item .button-content-wrapper {
            display: flex;
            align-items: center;
        }
        .sl-new-badge {
            position: relative;
            overflow: hidden;
            margin-left: auto;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.6px;
            line-height: 16px;
            color: #fff;
            background: linear-gradient(90deg, #f97316, #ef4444, #ec4899);
            background-size: 200% 100%;
            box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.55);
            animation: sl-new-pulse 1.8s ease-out infinite, sl-new-gradient 3s linear infinite;
        }
        .sl-new-badge::after {
            content: "";
            position: absolute;
            top: 0;
            left: -60%;
            width: 40%;
            height: 100%;
            background: linear-gradient(120deg, transparent, rgba(255, 255, 255, 0.75), transparent);
            transform: skewX(-20deg);
            animation: sl-new-shine 2.4s ease-in-out infinite;
        }
        .sl-new-item .button-icon i {
            display: inline-block;
            animation: sl-new-wiggle 2.4s ease-in-out infinite;
            transform-origin: 70% 70%;
        }
        @keyframes sl-new-pulse {
            0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.55); }
            70% { box-shadow: 0 0 0 8px rgba(239, 68, 68, 0); }
            100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }
        @keyframes sl-new-gradient {
            0% { background-position: 0% 50%; }
            100% { background-position: 200% 50%; }
        }
        @keyframes sl-new-shine {
            0%, 55% { left: -60%; }
            100% { left: 130%; }
        }
        @keyframes sl-new-wiggle {
            0%, 70%, 100% { transform: rotate(0deg); }
            75% { transform: rotate(-14deg); }
            80% { transform: rotate(12deg); }
            85% { transform: rotate(-8deg); }
            90% { transform: rotate(5deg); }
        }
        @media (prefers-reduced-motion: reduce) {
            .sl-new-badge,
            .sl-new-badge::after,
            .sl-new-item .button-icon i {
                animation: none;
            }
        }
    </style>
</div>