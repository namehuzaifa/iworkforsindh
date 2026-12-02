<?php

/*
 * Job alert push notifications for the iwork4sindh mobile app.
 *
 * When a job goes live, one FCM message is sent to a topic condition built
 * from the job's district and category. Phones subscribe to the topics
 * themselves, so no device tokens are stored here.
 */
return [

    // Master switch. Turn off to stop every job alert push.
    'enabled' => env('JOB_PUSH_ENABLED', true),

    // When true, FCM only checks the message and delivers nothing. Keep this
    // on for local and staging copies: topics are shared with the live app,
    // so a real send from a local database would reach real phones.
    'validate_only' => env('JOB_PUSH_VALIDATE_ONLY', false),

    // Project name in config/firebase.php.
    'firebase_project' => 'iwork4sindh',

    // The safety-net sweep only picks up jobs touched this many hours ago or
    // less, so it never reaches back into old jobs.
    'sweep_hours' => 48,
];
