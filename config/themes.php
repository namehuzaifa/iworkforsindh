<?php

/*
|--------------------------------------------------------------------------
| Website themes
|--------------------------------------------------------------------------
|
| A theme is a folder of Blade views that is searched before resources/views.
| A page the theme does not have falls back to the classic one, so no page
| or feature can go missing. The admin picks the theme on Settings > Theme
| (settings.website_theme). "classic" is resources/views itself.
|
*/

return [
    'default' => 'classic',

    'themes' => [
        'classic' => [
            'name' => 'Classic design',
            'description' => 'The original website design.',
            'views' => null,
            'thumbnail' => 'themes/classic.webp',
        ],
        'modern' => [
            'name' => 'New design',
            'description' => 'The new website design with the Ajrak header, new job cards and new dashboards.',
            'views' => resource_path('themes/modern'),
            'thumbnail' => 'themes/modern.webp',
        ],
    ],

    // Links in the header and footer of the new design. (The classic design
    // gets the first two from Settings > Custom CSS & JS.)
    'links' => [
        'whatsapp' => 'https://wa.me/923268036829',
        'pink_scooty' => 'https://smta.gos.pk/pink-scooty-registration',
        'google_play' => 'https://play.google.com/store/apps/details?id=com.sindh.iworkforsindh',
        'app_store' => 'https://apps.apple.com/pk/app/iwork4sindh/id6745734134',
    ],
];
