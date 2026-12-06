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

    /** 'xpro' or 'timer' for a plan. */
    public static function productOf(string $plan): string
    {
        return config("xpro.plans.$plan.product", 'xpro');
    }

    public static function productName(string $product): string
    {
        return config("xpro.products.$product.name", 'SOLEDAYO Xpro');
    }

    /** The plans of one product, without or with only renewals. */
    public static function plans(string $product, ?bool $renewal = null): array
    {
        return array_filter(config('xpro.plans'), fn ($p) => ($p['product'] ?? 'xpro') === $product
            && ($renewal === null || ! empty($p['renewal']) === $renewal));
    }

    /** The renewal plan's key for a product ('renewal', 'timer_renewal'). */
    public static function renewalPlan(string $product): ?string
    {
        return array_key_first(self::plans($product, true));
    }

    public static function newKey(string $product = 'xpro'): string
    {
        $prefix = config("xpro.products.$product.prefix", 'XPRO');
        do {
            $groups = [];
            for ($g = 0; $g < 3; $g++) {
                $s = '';
                for ($i = 0; $i < 4; $i++) {
                    $s .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
                }
                $groups[] = $s;
            }
            $key = $prefix . '-' . implode('-', $groups);
        } while (License::where('key', $key)->exists());
        return $key;
    }

    /** "xpro 7k2m 9qf4 ht3w" → "XPRO-7K2M-9QF4-HT3W" (and SDYX-… for SOLEDAYO X). */
    public static function normalise(string $typed, string $product = 'xpro'): string
    {
        $s = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $typed));
        $prefix = config("xpro.products.$product.prefix", 'XPRO');
        foreach (array_column(config('xpro.products'), 'prefix') as $p) {
            if (strlen($s) === 16 && str_starts_with($s, $p)) {
                $prefix = $p;
                $s = substr($s, 4);
            }
        }
        return $prefix . '-' . implode('-', str_split(substr($s, 0, 12), 4));
    }

    public static function create(Customer $customer, string $plan, ?string $note = null): License
    {
        return License::create([
            'customer_id' => $customer->id,
            'product' => self::productOf($plan),
            'key' => self::newKey(self::productOf($plan)),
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
            'product' => $l->product,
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
            'product' => $t->product,
            'machine' => $t->machine,
            'started' => $t->started_at->timestamp,
            'expires' => $t->expires_at->timestamp,
            'issued' => now()->timestamp,
        ]);
    }
}
