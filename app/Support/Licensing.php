<?php

namespace App\Support;

use App\Models\Activation;
use App\Models\License;
use App\Models\Trial;
use App\Models\Customer;

/** Makes licence keys and the signed files the app keeps. */
class Licensing
{
    // No 0/O, 1/I/L: keys are typed from emails and phone screenshots.
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public static function newKey(): string
    {
        do {
            $groups = [];
            for ($g = 0; $g < 3; $g++) {
                $s = '';
                for ($i = 0; $i < 4; $i++) {
                    $s .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
                }
                $groups[] = $s;
            }
            $key = 'XPRO-' . implode('-', $groups);
        } while (License::where('key', $key)->exists());
        return $key;
    }

    /** "xpro 7k2m 9qf4 ht3w" → "XPRO-7K2M-9QF4-HT3W". */
    public static function normalise(string $typed): string
    {
        $s = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $typed));
        if (str_starts_with($s, 'XPRO')) {
            $s = substr($s, 4);
        }
        return 'XPRO-' . implode('-', str_split(substr($s, 0, 12), 4));
    }

    public static function create(Customer $customer, string $plan, ?string $note = null): License
    {
        return License::create([
            'customer_id' => $customer->id,
            'key' => self::newKey(),
            'plan' => $plan,
            'seats' => (int) config("xpro.plans.$plan.seats", 1),
            'status' => 'active',
            'updates_until' => now()->addDays(config('xpro.updates_days'))->toDateString(),
            'note' => $note,
        ]);
    }

    /** Adds a year of updates (from today, or from the current end if it is later). */
    public static function renew(License $license): License
    {
        $from = $license->updates_until && $license->updates_until->isFuture() ? $license->updates_until->copy() : now();
        $license->update(['updates_until' => $from->addDays(config('xpro.updates_days'))->toDateString()]);
        return $license;
    }

    /** The signed licence file for one computer. */
    public static function licenseToken(License $l, Activation $a): string
    {
        $now = now()->timestamp;
        return Signer::sign([
            'v' => 1,
            'kind' => 'license',
            'key' => $l->key,
            'plan' => $l->plan,
            'plan_name' => $l->planName(),
            'seats' => $l->seats,
            'licensee' => $l->customer->licensee(),
            'machine' => $a->machine,
            'updates_until' => $l->updates_until?->toDateString(),
            'issued' => $now,
            'check_by' => $now + 86400 * config('xpro.check_days'),
            'valid_until' => $now + 86400 * config('xpro.offline_days'),
        ]);
    }

    public static function trialToken(Trial $t): string
    {
        return Signer::sign([
            'v' => 1,
            'kind' => 'trial',
            'machine' => $t->machine,
            'started' => $t->started_at->timestamp,
            'expires' => $t->expires_at->timestamp,
            'issued' => now()->timestamp,
        ]);
    }
}
