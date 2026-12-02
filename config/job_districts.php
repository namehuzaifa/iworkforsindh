<?php

/*
 * The 24 district ids the iwork4sindh app subscribes to, each with the other
 * names job posts use for it. The key goes into the FCM topics
 * district_<id> and dc_<id>_<category id>.
 *
 * Keep this in step with the app: a new or renamed id here needs an app
 * update too, or nobody will be subscribed to it.
 */
return [
    // Karachi division
    'karachi' => ['Karachi', 'Karachi Division', 'Karachi East', 'Karachi West', 'Karachi South', 'Karachi Central', 'Malir', 'Korangi', 'Keamari'],
    // Hyderabad division
    'hyderabad' => ['Hyderabad'],
    'jamshoro' => ['Jamshoro', 'Kotri'],
    'matiari' => ['Matiari', 'Hala'],
    'tando_allahyar' => ['Tando Allahyar'],
    'tando_muhammad_khan' => ['Tando Muhammad Khan', 'Tando Mohammad Khan'],
    'dadu' => ['Dadu', 'Mehar'],
    // Banbhore division
    'thatta' => ['Thatta', 'Makli'],
    'sujawal' => ['Sujawal'],
    'badin' => ['Badin'],
    // Sukkur division
    'sukkur' => ['Sukkur', 'Rohri'],
    'khairpur' => ['Khairpur', "Khairpur Mir's", 'Khairpur Mirs'],
    'ghotki' => ['Ghotki', 'Mirpur Mathelo', 'Daharki'],
    // Larkana division
    'larkana' => ['Larkana'],
    'kambar_shahdadkot' => ['Kambar Shahdadkot', 'Qambar Shahdadkot', 'Kamber', 'Qambar', 'Shahdadkot'],
    'shikarpur' => ['Shikarpur'],
    'jacobabad' => ['Jacobabad'],
    'kashmore' => ['Kashmore', 'Kandhkot', 'Kashmore Kandhkot'],
    // Mirpurkhas division
    'mirpurkhas' => ['Mirpurkhas', 'Mirpur Khas'],
    'umerkot' => ['Umerkot', 'Umarkot'],
    'tharparkar' => ['Tharparkar', 'Mithi', 'Thar'],
    // Shaheed Benazirabad division
    'shaheed_benazirabad' => ['Shaheed Benazirabad', 'Nawabshah', 'Benazirabad'],
    'naushahro_feroze' => ['Naushahro Feroze', 'Naushahro Feroz', 'Nausheroferoze', 'Moro'],
    'sanghar' => ['Sanghar', 'Shahdadpur'],
];
