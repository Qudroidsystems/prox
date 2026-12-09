<?php

// SoleXpro: what roles can be allowed to do. The apps read this list from the server
// (GET /api/prox/permissions), so a permission added here appears in every role editor by itself.
// Run `php artisan prox:sync` (or open the site once) after changing it.

return [

    'version' => '2.0.0',

    'permissions' => [
        'Presenting' => [
            'live.control' => 'Put slides on the screens (go live, next, clear, black, logo)',
            'schedule.edit' => 'Build and change the service schedule',
            'bible.show' => 'Find and show Bible passages',
            'songs.edit' => 'Add, edit and delete songs in the library',
            'media.manage' => 'Add and delete pictures, videos and presentations',
            'themes.edit' => 'Create and change slide themes',
            'outputs.manage' => 'Open, close and set up output screens',
            'led.control' => 'Control the LED wall and its zones',
            'timer.control' => 'Control the SOLEDAYO X timer from SoleXpro',
            'stage.message' => 'Send messages to the stage display',
        ],
        'Departments' => [
            'submit.songs' => 'Send songs to the media team (choir, music team)',
            'submit.announcements' => 'Send announcements to the media team (ushers, admin)',
            'inbox.review' => 'Accept, edit or return songs and announcements sent in',
        ],
        'Messages' => [
            'chat.use' => 'Use the team chat',
            'chat.urgent' => 'Send urgent messages that alert the operators',
        ],
        'Administration' => [
            'users.manage' => 'Create accounts and give people roles',
            'roles.manage' => 'Create roles and choose their permissions',
            'programs.manage' => 'Create programmes (services, events)',
            'settings.manage' => 'Change the church name and server settings',
            'licences.manage' => 'SoleXpro sales: licences, payments, trials and versions to download',
        ],
        'Website' => [
            'website.manage' => 'Website: help guides, the downloads library and the contact messages',
            'insights.view' => 'See the numbers: downloads, computers, trials, AI use and crash reports',
            'audit.view' => 'See the log of what staff changed in the console',
        ],
    ],

    // Ready-made roles created when the server is installed (the super admin can change or delete them).
    'starter_roles' => [
        ['Lead Operator', '#FFB020', 'Runs the presentation and the media team', [
            'live.control', 'schedule.edit', 'bible.show', 'songs.edit', 'media.manage', 'themes.edit', 'outputs.manage',
            'led.control', 'timer.control', 'stage.message', 'inbox.review', 'chat.use', 'chat.urgent',
        ]],
        ['Lyrics Operator', '#4FC3F7', 'Puts songs and scriptures on the screens', ['live.control', 'bible.show', 'stage.message', 'chat.use']],
        ['Pastor', '#B98CFF', 'Sends urgent messages and announcements', ['submit.announcements', 'chat.use', 'chat.urgent', 'stage.message']],
        ['Music Director', '#3DDC84', 'Sends songs and arrangements', ['submit.songs', 'chat.use']],
        ['Choir Member', '#3DDC84', 'Sends songs', ['submit.songs', 'chat.use']],
        ['Usher', '#FF9F7A', 'Sends announcements', ['submit.announcements', 'chat.use']],
    ],

    // Wrong passwords allowed per 15 minutes before signing in pauses.
    'login_attempts' => ['per_email' => 8, 'per_ip' => 24],
];
