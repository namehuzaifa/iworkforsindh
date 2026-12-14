<?php

return [
    /*
    | Turn on once the app version with the new sign-up is in the stores
    | (then run php artisan config:clear). On:
    |  - the old one-step POST /api/register answers 426 "update the app",
    |    so every new account goes through the emailed code
    |    (/api/register/start, /verify, /resend);
    |  - a candidate whose profile is not complete gets 403 with
    |    profile_incomplete: true from the candidate APIs, until
    |    POST /api/candidate/complete-profile is done.
    | Off (default), older app versions keep working as before.
    */
    'strict_signup' => (bool) env('MOBILE_APP_STRICT_SIGNUP', false),
];
