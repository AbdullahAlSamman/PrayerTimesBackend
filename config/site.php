<?php

/*
| Landing page content. Every value marked TODO is a placeholder until the
| real app details are supplied; the page renders fine with them as they are.
*/

return [
    'name' => env('SITE_NAME', 'Prayer Times'), // TODO: real app name
    'tagline' => 'Accurate daily prayer times, one tap away.', // TODO
    'description' => 'A simple, fast Android app that shows today\'s prayer times and counts down to the next prayer.', // TODO

    // TODO: Google Play listing URL. While null, the button shows "Coming soon".
    'play_store_url' => env('SITE_PLAY_STORE_URL'),

    'contact_email' => env('SITE_CONTACT_EMAIL'), // TODO

    // TODO: replace with the app's real features.
    'features' => [
        ['icon' => '🕌', 'title' => 'Daily prayer times', 'text' => 'Fajr, Sunrise, Dhuhr, Asr, Maghrib and Isha for every day of the year.'],
        ['icon' => '⏳', 'title' => 'Next prayer countdown', 'text' => 'See at a glance how long until the next prayer.'],
        ['icon' => '📅', 'title' => 'Hijri and Gregorian dates', 'text' => 'Both calendars side by side on every day.'],
        ['icon' => '🔔', 'title' => 'Prayer reminders', 'text' => 'Gentle notifications when it is time to pray.'],
    ],

    // TODO: screenshots, as paths under public/ (e.g. 'images/screen-1.png'). Empty hides the section.
    'screenshots' => [],
];
