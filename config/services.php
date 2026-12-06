<?php

return [

    'postmark' => ['token' => env('POSTMARK_TOKEN')],

    'resend' => ['key' => env('RESEND_KEY')],

    // AI features (passage suggestions, slides from sermon notes, sermon summaries). Put the church's
    // key in .env as ANTHROPIC_API_KEY; leave it empty to switch the AI features off.
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY', ''),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

];
