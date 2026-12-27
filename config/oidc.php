<?php

return [
    'driver_prefix' => 'oidc_',
    'connections' => [
        'google' => [
            'provider' => 'google',
            'client_id' => env('GOOGLE_CLIENT_ID'),
            'client_secret' => env('GOOGLE_CLIENT_SECRET'),
            'redirect' => env('GOOGLE_REDIRECT_URI'),
        ],
        'telegram' => [
            'provider' => 'telegram',
            'client_id' => env('TELEGRAM_CLIENT_ID'),
            'client_secret' => env('TELEGRAM_CLIENT_SECRET'),
            'redirect' => env('TELEGRAM_REDIRECT_URI'),
        ],
    ],
];
