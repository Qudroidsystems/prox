<?php

return [

    'postmark' => ['token' => env('POSTMARK_TOKEN')],

    'resend' => ['key' => env('RESEND_KEY')],

    // AI features (passage suggestions, slides from sermon notes, sermon summaries). Put the church's
    // key in .env as ANTHROPIC_API_KEY; leave it empty to switch the AI features off.
    // Paystack: the same .env settings as the other Qudroid portals.
    // PAYSTACK_MODE=sandbox uses the test keys (sk_test_…), live uses the live keys (sk_live_…).
    'paystack' => [
        'active'          => env('PAYSTACK_ACTIVE', true),
        'mode'            => env('PAYSTACK_MODE', 'sandbox'),
        'secret_key'      => env('PAYSTACK_SECRET_KEY'),
        'public_key'      => env('PAYSTACK_PUBLIC_KEY'),
        'test_secret_key' => env('PAYSTACK_TEST_SECRET_KEY'),
        'test_public_key' => env('PAYSTACK_TEST_PUBLIC_KEY'),
        'live_secret_key' => env('PAYSTACK_LIVE_SECRET_KEY'),
        'live_public_key' => env('PAYSTACK_LIVE_PUBLIC_KEY'),
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY', ''),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),
        // AI requests allowed per day on this server (all users together), so a stuck app cannot run up the bill.
        'daily_limit' => (int) env('AI_DAILY_LIMIT', 500),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

];
