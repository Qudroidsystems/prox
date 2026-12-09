<?php

namespace App\Support;

use App\Mail\LicenseKeyMail;
use App\Models\License;
use App\Models\Coupon;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Payments through Paystack: start a payment (the customer is sent to Paystack's page), confirm it
 * when they come back or when Paystack notifies us, then make (or renew) the licence and email the key.
 */
class Paystack
{
    /** 'live' or 'sandbox' (PAYSTACK_MODE). */
    public static function mode(): string
    {
        return config('services.paystack.mode') === 'live' ? 'live' : 'sandbox';
    }

    /**
     * The secret key for the mode, as in the other portals: live → PAYSTACK_LIVE_SECRET_KEY, then
     * PAYSTACK_SECRET_KEY; sandbox → PAYSTACK_TEST_SECRET_KEY, then PAYSTACK_SECRET_KEY. Only a key of
     * the right kind (sk_live_… or sk_test_…) is used, so a test key never takes real money and the other way round.
     */
    public static function secret(): ?string
    {
        $c = (array) config('services.paystack', []);
        $set = self::mode() === 'live' ? 'live' : 'test';
        foreach ([$c[$set . '_secret_key'] ?? null, $c['secret_key'] ?? null] as $k) {
            if (is_string($k) && str_starts_with(trim($k), "sk_{$set}_")) {
                return trim($k);
            }
        }
        return null;
    }

    public static function enabled(): bool
    {
        return filter_var(config('services.paystack.active', true), FILTER_VALIDATE_BOOL) && self::secret() !== null;
    }

    /** Why payments are off, for the console ('' when they are on). */
    public static function problem(): string
    {
        if (! filter_var(config('services.paystack.active', true), FILTER_VALIDATE_BOOL)) {
            return 'Payments are switched off (PAYSTACK_ACTIVE=false).';
        }
        if (self::secret() === null) {
            return self::mode() === 'live'
                ? 'Payments are off: no live secret key (sk_live_…) in PAYSTACK_LIVE_SECRET_KEY or PAYSTACK_SECRET_KEY.'
                : 'Payments are off: no test secret key (sk_test_…) in PAYSTACK_TEST_SECRET_KEY or PAYSTACK_SECRET_KEY.';
        }
        return '';
    }

    private static function http()
    {
        return Http::withToken((string) self::secret())->acceptJson()->timeout(30)->baseUrl(config('xpro.paystack.base'));
    }

    /** Creates the order and returns Paystack's payment page address. */
    public static function start(Order $order, string $callbackUrl): string
    {
        $res = self::http()->post('/transaction/initialize', [
            'email' => $order->customer->email,
            'amount' => $order->amount,
            'currency' => $order->currency,
            'reference' => $order->reference,
            'callback_url' => $callbackUrl,
            'metadata' => ['order_id' => $order->id, 'plan' => $order->plan],
        ]);
        if (! $res->successful() || ! $res->json('status')) {
            throw new RuntimeException($res->json('message') ?: 'Paystack did not start the payment.');
        }
        $order->update(['gateway' => ['access_code' => $res->json('data.access_code')]]);
        return (string) $res->json('data.authorization_url');
    }

    public static function newReference(): string
    {
        return 'XPRO-' . now()->format('ymd') . '-' . Str::upper(Str::random(10));
    }

    /** Asks Paystack whether the order was paid, and fulfils it if so. True when paid. */
    public static function confirm(Order $order): bool
    {
        if ($order->status === 'paid') {
            return true;
        }
        $res = self::http()->get('/transaction/verify/' . rawurlencode($order->reference));
        if (! $res->successful()) {
            return false;
        }
        $data = $res->json('data') ?? [];
        if (($data['status'] ?? '') !== 'success') {
            if (in_array($data['status'] ?? '', ['failed', 'abandoned', 'reversed'], true)) {
                $order->update(['status' => 'failed']);
            }
            return false;
        }
        if ((int) ($data['amount'] ?? 0) !== (int) $order->amount || strtoupper($data['currency'] ?? '') !== $order->currency) {
            $order->update(['status' => 'failed', 'gateway' => array_merge($order->gateway ?? [], ['mismatch' => $data])]);
            return false;
        }
        self::fulfil($order, $data);
        return true;
    }

    /** Paystack's notification signature: HMAC-SHA512 of the raw body with the secret key. */
    public static function validSignature(string $body, ?string $signature): bool
    {
        return self::enabled() && $signature && hash_equals(hash_hmac('sha512', $body, (string) self::secret()), $signature);
    }

    /** Marks the order paid, makes or renews the licence and emails the key (only once). */
    public static function fulfil(Order $order, array $gateway = []): License
    {
        [$license, $done] = DB::transaction(function () use ($order, $gateway) {
            $o = Order::whereKey($order->id)->lockForUpdate()->first();
            if ($o->status === 'paid' && $o->license) {
                return [$o->license, false]; // already fulfilled (the callback and the notification both arrive)
            }
            $plan = config("xpro.plans.{$o->plan}");
            if (! empty($plan['renewal'])) {
                $license = License::findOrFail($o->license_id);
                Licensing::renew($license);
            } else {
                $license = Licensing::create($o->customer, $o->plan);
            }
            $o->update([
                'status' => 'paid',
                'paid_at' => now(),
                'license_id' => $license->id,
                'gateway' => array_merge($o->gateway ?? [], ['paid' => array_intersect_key($gateway, array_flip(['id', 'channel', 'paid_at', 'customer']))]),
            ]);
            if ($o->coupon_id) {
                Coupon::whereKey($o->coupon_id)->increment('used');
            }
            return [$license, true];
        });
        if ($done) {
            Mail::to($order->customer->email)->send(new LicenseKeyMail($license->load('customer'), ! empty(config("xpro.plans.{$order->plan}.renewal"))));
        }
        $order->refresh();
        return $license;
    }
}
