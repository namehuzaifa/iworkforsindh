@extends('frontend.layouts.native')

{{--
    Public page (no login) that explains how to delete an account and what
    happens to the data. Google Play's Data safety form links here, and the
    privacy policy points to it. The words are the same as on the classic page
    (resources/views/frontend/pages/delete-account.blade.php): change both. Keep
    them in line with App\Services\AccountDeletionService, which does the deletion.
--}}

@section('title', 'Delete your account')
@section('description', 'How to delete your iWork4Sindh account and its data, and what is deleted and kept.')

@section('main')
    <x-iw.legal title="Delete your account">
        <p>
            This page explains how to delete your <strong>iWork4Sindh</strong> account and the data
            that belongs to it. iWork4Sindh is run by the Information Department, Government of Sindh.
            The iWork4Sindh website and the iWork4Sindh mobile app use the same account, so deleting it
            here also deletes it in the app.
        </p>

        <h2>Delete your account yourself</h2>
        <ol>
            <li>
                <a href="{{ route('login') }}">Sign in at iwork4sindh.com</a> the same way you sign in
                to the app. If you have forgotten your password,
                <a href="{{ route('password.request') }}">reset it here</a>.
            </li>
            <li>
                Open your settings:
                <a href="{{ route('candidate.setting') }}">job seekers</a> or
                <a href="{{ route('company.setting') }}">employers</a>.
            </li>
            <li>Open the <strong>Account Setting</strong> tab.</li>
            <li>Under <strong>Close/Delete Account</strong>, click <strong>Close Account</strong> and confirm.</li>
        </ol>
        <p>
            Your account is deleted straight away. You are signed out of the website, and the app is
            signed out on all your devices.
        </p>

        <h2>Ask us to delete it</h2>
        <p>
            If you cannot sign in,
            @if (! empty($setting?->email))
                email us at <a href="mailto:{{ $setting->email }}?subject=Delete%20my%20account">{{ $setting->email }}</a>
            @else
                write to us through the <a href="{{ route('website.contact') }}">contact page</a>
            @endif
            from the email address on your account, with the subject <strong>Delete my account</strong>.
            Tell us your name and the email address or phone number on the account. We may contact you
            to check that the account is yours. When it has been deleted, we will reply to let you know.
        </p>

        <h2>What is deleted</h2>
        <p>Deleting your account permanently removes:</p>
        <ul>
            <li>Your account: name, username, email address, phone number, password and profile picture.</li>
            <li>
                <strong>Job seekers:</strong> your profile and its details (education, experience, skills,
                languages, contact details and social links), uploaded CVs and resumes, job applications,
                saved jobs, followed companies and job alerts.
            </li>
            <li>
                <strong>Employers:</strong> the company profile, logo, banner and verification documents, all
                job posts with the applications received for them, saved candidates, and plan and payment
                history.
            </li>
            <li>Courses you listed in Learn &amp; Earn.</li>
            <li>Messages, notifications, counselling bookings and reviews, and comments on posts.</li>
        </ul>
        <p>Deleted data cannot be recovered.</p>

        <h2>What we keep</h2>
        <ul>
            <li>
                Certificates already issued to you for iWork4Sindh courses. The name, course and date on
                the certificate are kept so that the certificate can still be verified. They are no longer
                linked to an account.
            </li>
            <li>
                Messages you sent through the contact form. These go to our support team by email and are
                not part of your account.
            </li>
            <li>
                CVs that an employer downloaded before you deleted your account. Those copies are held by
                that employer.
            </li>
            <li>
                Employers: our internal log of job posts that our team removed as duplicates (a copy of the
                post and the company name).
            </li>
            <li>
                Skilled labour registrations, including the worker's details, CNIC and photos. These are
                not deleted.
            </li>
        </ul>

        <h2>Delete some data without deleting your account</h2>
        <p>
            After signing in, you can delete uploaded CVs, change or remove profile details and turn off
            job alerts in your settings. Employers can delete their job posts from the dashboard.
        </p>

        <p>
            For more about how we handle your data, read our
            <a href="{{ route('website.privacyPolicy') }}">Privacy Policy</a>.
        </p>
    </x-iw.legal>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ iw_asset('css/area-account.css') }}">
@endsection
