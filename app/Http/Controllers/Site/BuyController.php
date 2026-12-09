<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;

use App\Models\Coupon;
use App\Models\License;
use App\Models\Order;
use App\Support\Licensing;
use App\Support\Paystack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class BuyController extends Controller
{
    private function plan(string $plan): array
    {
        $p = config("xpro.plans.$plan");
        abort_unless($p, 404);
        return $p;
    }

    /** Checkout: the plan, the currency, and (for a renewal) which licence. */
    public function show(Request $r, string $plan)
    {
        return view('site.buy', [
            'key' => $plan,
            'plan' => $this->plan($plan),
            'product' => Licensing::productName(Licensing::productOf($plan)),
            'licenses' => $r->user('customer')->licenses()->where('status', 'active')->where('product', Licensing::productOf($plan))->get(),
            'ready' => Paystack::enabled(),
            'coupon' => filled($r->query('coupon')) ? Coupon::usable($r->query('coupon'), $plan) : null,
            'couponTried' => filled($r->query('coupon')),
        ]);
    }

    public function start(Request $r, string $plan)
    {
        $p = $this->plan($plan);
        $d = $r->validate(['currency' => 'required|in:NGN,USD', 'license_id' => 'nullable|integer', 'coupon' => 'nullable|string|max:40']);
        $full = $d['currency'] === 'NGN' ? $p['ngn'] : $p['usd'];
        if ($full <= 0) {
            return back()->withErrors(['currency' => 'This price is not set yet. Please contact us.']);
        }
        $coupon = null;
        if (filled($d['coupon'] ?? null)) {
            $coupon = Coupon::usable($d['coupon'], $plan);
            if (! $coupon) {
                return back()->withInput()->withErrors(['coupon' => 'That discount code is not valid for this purchase (or it has ended).']);
            }
        }
        $price = $coupon ? $coupon->apply($full) : $full;
        $licenseId = null;
        if (! empty($p['renewal'])) {
            $l = License::where('customer_id', $r->user('customer')->id)->where('product', Licensing::productOf($plan))->whereKey($d['license_id'] ?? 0)->first();
            if (! $l) {
                return back()->withErrors(['license_id' => 'Choose the licence to renew.']);
            }
            $licenseId = $l->id;
        }
        $order = fn () => Order::create([
            'customer_id' => $r->user('customer')->id,
            'plan' => $plan,
            'license_id' => $licenseId,
            'coupon_id' => $coupon?->id,
            'currency' => $d['currency'],
            'amount' => $price * 100,
            'discount' => ($full - $price) * 100,
            'reference' => Paystack::newReference(),
        ]);
        // A code that takes the whole price off: no payment page, the licence is made straight away.
        if ($price === 0) {
            Paystack::fulfil($order(), ['channel' => 'coupon']);
            return redirect()->route('site.account')->with('notice', 'Done! Your discount code covered the whole price. Your licence key is below (and in your email).');
        }
        if (! Paystack::enabled()) {
            return back()->withErrors(['currency' => 'Payments are not open yet. Please contact us.']);
        }
        $order = $order();
        try {
            return redirect()->away(Paystack::start($order, route('paystack.callback')));
        } catch (Throwable $e) {
            Log::warning('Paystack start failed', ['order' => $order->id, 'error' => $e->getMessage()]);
            $order->update(['status' => 'failed']);
            return back()->withErrors(['currency' => 'The payment could not start: ' . $e->getMessage()]);
        }
    }

    /** Paystack sends the customer back here. */
    public function callback(Request $r)
    {
        $order = Order::where('reference', (string) $r->query('reference'))->first();
        if (! $order) {
            return redirect()->route('site.account')->withErrors(['payment' => 'We could not find that payment.']);
        }
        if (Paystack::confirm($order)) {
            return redirect()->route('site.account')->with('notice', 'Thank you! Your payment went through and your licence key is below (and in your email).');
        }
        return redirect()->route('site.account')->withErrors(['payment' => 'The payment did not go through. You have not been charged; you can try again.']);
    }

    /** Paystack's server tells us about payments (also when the customer closes the page early). */
    public function webhook(Request $r)
    {
        if (! Paystack::validSignature($r->getContent(), $r->header('x-paystack-signature'))) {
            return response('bad signature', 401);
        }
        if ($r->input('event') === 'charge.success') {
            $order = Order::where('reference', (string) $r->input('data.reference'))->first();
            if ($order) {
                Paystack::confirm($order);
            }
        }
        return response('ok');
    }
}
