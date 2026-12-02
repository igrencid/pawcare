<?php

return [

    'resend' => [
        'key' => env('RESEND_API_KEY'),
        'immediate' => env('PAWCARE_IMMEDIATE_NOTIFICATIONS', env('APP_ENV') !== 'testing'),
        'webhook_secret' => env('RESEND_WEBHOOK_SECRET'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),

        // Callback login Google yang sudah dipakai PawCare.
        'redirect' => env('GOOGLE_REDIRECT_URI'),

        // Callback khusus koneksi Google Calendar.
        'calendar_redirect' => env('GOOGLE_CALENDAR_REDIRECT_URI'),
    ],
];