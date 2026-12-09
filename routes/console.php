<?php

use App\Support\Permissions;
use App\Support\Signer;
use Illuminate\Support\Facades\Artisan;

Artisan::command('prox:sync', function () {
    Permissions::sync();
    $this->info('Permissions are up to date with config/prox.php.');
})->purpose('Update the permission list from config/prox.php');

Artisan::command('prox:starter-roles', function () {
    Permissions::seedStarterRoles();
    $this->info('Ready-made roles added (existing roles were left as they are).');
})->purpose('Add the ready-made roles (Lead Operator, Pastor, Usher…)');

/*
 * SoleXpro licences:
 * php artisan xpro:keys --write    writes the signing secret into .env (only when none is there yet)
 * php artisan xpro:public-key      the public key to build into the app
 */
Artisan::command('xpro:keys {--write}', function () {
    [$secret, $public] = Signer::newKeys();
    if ($this->option('write')) {
        $env = base_path('.env');
        $text = file_exists($env) ? file_get_contents($env) : '';
        if (preg_match('/^XPRO_SIGN_SECRET=.+$/m', $text)) {
            $this->error('.env already has XPRO_SIGN_SECRET. Changing it would invalidate every licence already activated, so it was left alone.');
            return 1;
        }
        $text = preg_replace('/^XPRO_SIGN_SECRET=.*$/m', '', $text);
        file_put_contents($env, rtrim($text) . "\nXPRO_SIGN_SECRET={$secret}\n");
        $this->info('Secret key written to .env. Keep a safe copy of it: without it no licence can be checked.');
    } else {
        $this->line("XPRO_SIGN_SECRET={$secret}");
    }
    $this->line("Public key for the app: {$public}");
})->purpose('Make the key pair that signs SoleXpro licences');

Artisan::command('xpro:public-key', function () {
    $this->line(Signer::publicKey());
})->purpose('Show the public key the app uses to check licences');

/*
 * Reminder emails (updates ending, trials ending). Runs every morning with Laravel's scheduler: on cPanel add one
 * cron job:  * * * * * cd ~/prox_app && php artisan schedule:run >> /dev/null 2>&1
 */
Artisan::command('xpro:reminders', function () {
    $sent = \App\Support\Reminders::send();
    $this->info('Reminders sent: ' . collect($sent)->map(fn ($n, $k) => "$k $n")->implode(', '));
})->purpose('Email customers whose updates or trial end soon');

\Illuminate\Support\Facades\Schedule::command('xpro:reminders')->dailyAt('08:00');
