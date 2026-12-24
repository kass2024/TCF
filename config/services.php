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
    'dodo' => [
        'enabled' => env('DODO_PAYMENTS_ENABLED', false),
        'api_key' => env('DODO_PAYMENTS_API_KEY'),
        'webhook_key' => env('DODO_PAYMENTS_WEBHOOK_KEY'),
        'base_url' => env('DODO_PAYMENTS_BASE_URL'),
        'products' => [
            'essentiel' => env('DODO_PRODUCT_FORMATION_ESSENTIEL', 'pdt_0NuXCzO9o9vNsZSC1g22y'),
            'progression' => env('DODO_PRODUCT_FORMATION_PROGRESSION', 'pdt_0NuXDCF25tSA05QTax2HR'),
            'standard' => env('DODO_PRODUCT_FORMATION_PROGRESSION', 'pdt_0NuXDCF25tSA05QTax2HR'),
            'intensif' => env('DODO_PRODUCT_FORMATION_INTENSIF', 'pdt_0NuXDVLOKdzbHNFnTPpF5'),
            'platinum' => env('DODO_PRODUCT_FORMATION_INTENSIF', 'pdt_0NuXDVLOKdzbHNFnTPpF5'),
            'bronze' => env('DODO_PRODUCT_ENTRAINEMENT_EXPRESS', 'pdt_0NuXDe7JoAgQTRsKRnExy'),
            'silver' => env('DODO_PRODUCT_ENTRAINEMENT_ESSENTIEL', 'pdt_0NuXDnxbWs2G3zMmd2vzQ'),
            'gold' => env('DODO_PRODUCT_ENTRAINEMENT_INTENSIF', 'pdt_0NuXDw9Dj4zBbE3kjQxnu'),
        ],
    ],
    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY') ?: env('GOOGLE_AI_API_KEY'),
        'model' => env('GEMINI_MODEL') ?: env('GOOGLE_AI_MODEL') ?: 'gemini-2.5-flash',
    ],
];
