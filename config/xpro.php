<?php

/*
 * SoleXpro sales and licensing. Prices, keys and the payment account come from .env, so they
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

    // What the website sells. Each has its own trial, keys (prefix), downloads and versions.
    'products' => [
        'xpro' => ['name' => 'SoleXpro', 'prefix' => 'XPRO', 'what' => 'church presentation software'],
        'timer' => ['name' => 'SOLEDAYO X', 'prefix' => 'SDYX', 'what' => 'service and event timer'],
    ],

    // Plans: 'product' says which app (xpro when missing).
    'plans' => [
        'standard' => [
            'product' => 'xpro',
            'name' => 'Standard',
            'seats' => 2,
            'ngn' => (int) env('XPRO_PRICE_STANDARD_NGN', 0),
            'usd' => (int) env('XPRO_PRICE_STANDARD_USD', 0),
            'features' => ['2 computers', 'Main screen and stage display', 'Songs, Bible, media, templates', '1 year of updates'],
        ],
        'pro' => [
            'product' => 'xpro',
            'name' => 'Pro',
            'seats' => 3,
            'ngn' => (int) env('XPRO_PRICE_PRO_NGN', 0),
            'usd' => (int) env('XPRO_PRICE_PRO_USD', 0),
            'features' => ['3 computers', 'Everything in Standard', 'LED walls, live cameras, recording', 'Several operators, Connect app, AI help', '1 year of updates'],
            'featured' => true,
            'badge' => 'Most churches',
        ],
        'renewal' => [
            'product' => 'xpro',
            'name' => 'Updates renewal',
            'renewal' => true,
            'ngn' => (int) env('XPRO_PRICE_RENEWAL_NGN', 0),
            'usd' => (int) env('XPRO_PRICE_RENEWAL_USD', 0),
            'features' => ['Another year of new versions', 'Your licence keeps working without it', 'Renew from your account'],
        ],
        'timer' => [
            'product' => 'timer',
            'name' => 'SOLEDAYO X',
            'seats' => 2,
            'ngn' => (int) env('XPRO_PRICE_TIMER_NGN', 0),
            'usd' => (int) env('XPRO_PRICE_TIMER_USD', 0),
            'features' => ['2 computers', 'Countdown on the screen and the pulpit', 'Run sheets for every service', 'Phone remote', '1 year of updates'],
            'featured' => true,
        ],
        'timer_renewal' => [
            'product' => 'timer',
            'name' => 'Updates renewal',
            'renewal' => true,
            'ngn' => (int) env('XPRO_PRICE_TIMER_RENEWAL_NGN', 0),
            'usd' => (int) env('XPRO_PRICE_TIMER_RENEWAL_USD', 0),
            'features' => ['Another year of new versions', 'Your licence keeps working without it', 'Renew from your account'],
        ],
    ],

    // Paystack's address (the keys and the mode are in config/services.php, from the PAYSTACK_* lines in .env).
    'paystack' => [
        'base' => 'https://api.paystack.co',
    ],
    'support_email' => env('XPRO_SUPPORT_EMAIL', ''),

    // The website's credits line ("Developed by … · Owned by …") and community links.
    'brand' => [
        'developer' => env('XPRO_DEVELOPER', 'Qudroid Systems'),
        'owner' => env('XPRO_OWNER', 'THE EXPRESSION CHURCH'),
        'whatsapp' => env('XPRO_WHATSAPP_URL', ''),
        'youtube' => env('XPRO_YOUTUBE_URL', ''),
    ],
];
