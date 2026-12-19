<?php

return [
    'pcloud' => ['access_token' => env('PCLOUD_ACCESS_TOKEN')],
    'mopay' => [
        'base_url' => env('MOPAY_SERVER_BASE_URL'),
        'auth_key' => env('MOPAY_AUTH_KEY'),
        'bearer_token' => env('MOPAY_BEARER_TOKEN'),
        'token_url' => env('MOPAY_TOKEN_URL'),
        'account_id' => env('MOPAY_ACCOUNT_ID'),
        'category' => env('MOPAY_CATEGORY', 'BIZAO'),
        'operator' => env('MOPAY_DEFAULT_MNO', 'mtn'),
    ],
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],
];
