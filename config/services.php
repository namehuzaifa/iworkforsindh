<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // "Continue with Google": the keys live in the server's .env (never in
    // git); GOOGLE_LOGIN_ACTIVE=true shows the button once they are set
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID', ''),
        'client_secret' => env('GOOGLE_CLIENT_SECRET', ''),
        // the full https address on the live site (GOOGLE_REDIRECT_URI), so a
        // proxy in front cannot turn it into http, which Google would refuse
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
        'analytics_id' => config('templatecookie.google_analytics'),
        'active' => (bool) env('GOOGLE_LOGIN_ACTIVE', false),
        // the app's Android / iOS client IDs (comma-separated): a Google ID
        // token from the app may be made for one of these or for client_id
        'app_client_ids' => array_values(array_filter(array_map('trim', explode(',', (string) env('GOOGLE_APP_CLIENT_IDS', ''))))),
        // set from .env: the admin settings page does not write these
        'from_env' => (bool) env('GOOGLE_CLIENT_ID'),
    ],

    'facebook' => [
        'client_id' => '',
        'client_secret' => '',
        'redirect' => '/auth/facebook/callback',
        'active' => false,
    ],

    'twitter' => [
        'client_id' => '',
        'client_secret' => '',
        'redirect' => '/auth/twitter/callback',
        'active' => false,
    ],

    'linkedin-openid' => [
        'client_id' => '',
        'client_secret' => '',
        'redirect' => '/auth/linkedin-openid/callback',
        'active' => false,
    ],

    'github' => [
        'client_id' => '',
        'client_secret' => '',
        'redirect' => '/auth/github/callback',
        'active' => false,
    ],

    // The job scraper posts through POST /api/scraper/jobs. It sends `key` in
    // the X-API-KEY header, and every job it posts goes to `company_id`.
    'scraper' => [
        'key' => env('SCRAPER_API_KEY'),
        'company_id' => env('SCRAPER_COMPANY_ID'),
    ],
];
