<?php

/*
 * SOLEDAYO Xpro sales and licensing. Prices, keys and the payment account come from .env, so they
 * are never in the code.
 */
return [
    // Length of the free trial, in days.
    'trial_days' => (int) env('XPRO_TRIAL_DAYS', 30),

    // The app checks in about this often when online, and keeps working this long offline after its
    // last check-in (so a church without internet for weeks is never stopped on a Sunday).
    'check_days' => 30,
    'offline_days' => 180,

    // Ed25519 secret key (base64) that signs licences: `php artisan xpro:keys --write` makes it.
    // The matching public key goes into the app.
    'sign_secret' => env('XPRO_SIGN_SECRET', ''),

    // Days of updates a licence (or a renewal) gives.
    'updates_days' => 365,

    'plans' => [
        'standard' => [
            'name' => 'Standard',
            'seats' => 2,
            'ngn' => (int) env('XPRO_PRICE_STANDARD_NGN', 0),
            'usd' => (int) env('XPRO_PRICE_STANDARD_USD', 0),
            'features' => ['2 computers', 'Main screen and stage display', 'Songs, Bible, media, templates', '1 year of updates'],
        ],
        'pro' => [
            'name' => 'Pro',
            'seats' => 3,
            'ngn' => (int) env('XPRO_PRICE_PRO_NGN', 0),
            'usd' => (int) env('XPRO_PRICE_PRO_USD', 0),
            'features' => ['3 computers', 'Everything in Standard', 'LED walls, live cameras, recording', 'Several operators, Connect app, AI help', '1 year of updates'],
            'featured' => true,
        ],
        'renewal' => [
            'name' => 'Updates renewal',
            'renewal' => true,
            'ngn' => (int) env('XPRO_PRICE_RENEWAL_NGN', 0),
            'usd' => (int) env('XPRO_PRICE_RENEWAL_USD', 0),
            'features' => ['Another year of new versions', 'Your licence keeps working without it', 'Renew from your account'],
        ],
    ],

    'paystack' => [
        'secret' => env('PAYSTACK_SECRET_KEY', ''),
        'public' => env('PAYSTACK_PUBLIC_KEY', ''),
        'base' => 'https://api.paystack.co',
    ],

    'support_email' => env('XPRO_SUPPORT_EMAIL', ''),
];
