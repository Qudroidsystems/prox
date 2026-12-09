<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Activation;
use App\Models\Coupon;
use App\Models\License;
use App\Models\Order;
use App\Models\Release;
use App\Models\Trial;
use App\Models\Customer;
use App\Mail\LicenseKeyMail;
use App\Support\Audit;
use App\Support\Licensing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** In the church console: SoleXpro sales, licences, trials and the versions to download (permission licences.manage). */
class SalesController extends Controller
{
    public function dashboard()
    {
        $paid = Order::where('status', 'paid');
        return view('sales.overview', [
            'stats' => [
                'SoleXpro licences sold' => (clone $paid)->whereIn('plan', array_keys(Licensing::plans('xpro', false)))->count(),
                'SOLEDAYO X licences sold' => (clone $paid)->whereIn('plan', array_keys(Licensing::plans('timer', false)))->count(),
                'Renewals' => (clone $paid)->whereIn('plan', ['renewal', 'timer_renewal'])->count(),
                'Naira received' => '₦' . number_format((clone $paid)->where('currency', 'NGN')->sum('amount') / 100),
                'Dollars received' => '$' . number_format((clone $paid)->where('currency', 'USD')->sum('amount') / 100),
                'Trials started (30 days)' => Trial::where('started_at', '>=', now()->subDays(30))->count(),
                'Computers active' => Activation::whereNull('deactivated_at')->count(),
            ],
            'orders' => Order::with('customer')->latest()->limit(10)->get(),
        ]);
    }

    public function licenses(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $list = License::with('customer')->withCount(['activations as in_use' => fn ($x) => $x->whereNull('deactivated_at')])
            ->when($q !== '', fn ($x) => $x->where('key', 'like', "%$q%")->orWhereHas('customer', fn ($u) => $u->where('email', 'like', "%$q%")->orWhere('church', 'like', "%$q%")->orWhere('name', 'like', "%$q%")))
            ->latest()->paginate(30)->withQueryString();
        return view('sales.licences', ['licenses' => $list, 'q' => $q, 'plans' => collect(config('xpro.plans'))->reject(fn ($p) => ! empty($p['renewal']))->sortBy(fn ($p) => $p['product'] ?? 'xpro')]);
    }

    /** A licence without payment (a partner church, a replacement…), emailed to the customer. */
    public function issue(Request $r)
    {
        $d = $r->validate(['email' => 'required|email|exists:customers,email', 'plan' => 'required|in:' . implode(',', array_keys(collect(config('xpro.plans'))->reject(fn ($p) => ! empty($p['renewal']))->all())), 'note' => 'nullable|string|max:190'], ['email.exists' => 'That person needs a customer account on the website first.']);
        $u = Customer::where('email', $d['email'])->first();
        $l = Licensing::create($u, $d['plan'], $d['note'] ?? 'Issued by an administrator');
        Mail::to($u->email)->send(new LicenseKeyMail($l->load('customer')));
        Audit::log('licence.issued', $l, ['key' => $l->key, 'email' => $u->email, 'plan' => $d['plan']]);
        return back()->with('success', "Licence {$l->key} made for {$u->email} and emailed.");
    }

    public function setStatus(Request $r, License $license)
    {
        $d = $r->validate(['status' => 'required|in:active,revoked,refunded']);
        $license->update(['status' => $d['status']]);
        Audit::log('licence.' . $d['status'], $license, ['key' => $license->key]);
        return back()->with('success', "{$license->key} is now {$d['status']}.");
    }

    /** Frees every computer of a licence (the customer lost access to their old laptops). */
    public function resetComputers(License $license)
    {
        $license->activations()->whereNull('deactivated_at')->update(['deactivated_at' => now()]);
        Audit::log('licence.computers_reset', $license, ['key' => $license->key]);
        return back()->with('success', "All computers of {$license->key} were removed.");
    }

    public function orders()
    {
        return view('sales.payments', ['orders' => Order::with('customer', 'license')->latest()->paginate(40)]);
    }

    public function trials()
    {
        return view('sales.trials', ['trials' => Trial::latest('started_at')->paginate(40)]);
    }

    public function releases()
    {
        return view('sales.versions', ['releases' => Release::orderBy('product')->orderByDesc('id')->get()]);
    }

    public function addRelease(Request $r)
    {
        $d = $r->validate([
            'product' => 'required|in:' . implode(',', array_keys(config('xpro.products'))),
            'platform' => 'required|in:' . implode(',', array_keys(Release::PLATFORMS)),
            'arch' => 'nullable|in:' . implode(',', array_keys(Release::ARCHES)),
            'channel' => 'nullable|in:stable,beta',
            'version' => ['required', 'string', 'max:20', 'regex:/^\d+\.\d+\.\d+$/'],
            'title' => 'nullable|string|max:160',
            'url' => 'required|url|max:250',
            'size_mb' => 'nullable|numeric|min:0|max:100000',
            'sha256' => ['nullable', 'string', 'regex:/^[A-Fa-f0-9]{64}$/'],
            'min_os' => 'nullable|string|max:40',
            'notes' => 'nullable|string|max:5000',
        ], ['version.regex' => 'Write the version as 1.2.0.', 'sha256.regex' => 'The SHA-256 checksum is 64 letters and numbers (shasum -a 256 file).']);
        $d['arch'] = $d['arch'] ?? 'universal';
        $d['channel'] = $d['channel'] ?? 'stable';
        $rel = Release::create(collect($d)->except('size_mb')->all() + [
            'size' => isset($d['size_mb']) ? (int) round($d['size_mb'] * 1048576) : null,
            'sha256' => isset($d['sha256']) ? strtolower($d['sha256']) : null,
            'mandatory' => $r->boolean('mandatory'),
            'published' => true,
        ]);
        Audit::log('release.published', $rel, ['version' => $rel->version, 'platform' => $rel->platform, 'arch' => $rel->arch, 'channel' => $rel->channel]);
        return back()->with('success', Licensing::productName($d['product']) . " {$d['version']} for {$rel->platformName()} ({$rel->archName()}" . ($rel->channel === 'beta' ? ', beta' : '') . ') is published.');
    }

    /** Changes a version's title, notes and must-install flag (the installer itself is a new version). */
    public function updateRelease(Request $r, Release $release)
    {
        $d = $r->validate(['title' => 'nullable|string|max:160', 'notes' => 'nullable|string|max:5000', 'channel' => 'required|in:stable,beta']);
        $release->update($d + ['mandatory' => $r->boolean('mandatory')]);
        Audit::log('release.edited', $release, ['version' => $release->version]);
        return back()->with('success', "Version {$release->version} is saved.");
    }

    public function toggleRelease(Release $release)
    {
        $release->update(['published' => ! $release->published]);
        Audit::log($release->published ? 'release.shown' : 'release.hidden', $release, ['version' => $release->version]);
        return back();
    }

    public function coupons()
    {
        return view('sales.coupons', ['coupons' => Coupon::withCount(['orders as paid_orders' => fn ($q) => $q->where('status', 'paid')])->latest()->get()]);
    }

    public function addCoupon(Request $r)
    {
        $r->merge(['code' => Coupon::normalise($r->input('code'))]);
        $d = $r->validate([
            'code' => 'required|string|min:3|max:40|unique:coupons,code',
            'percent_off' => 'required|integer|min:1|max:100',
            'plans' => 'nullable|array',
            'plans.*' => 'in:' . implode(',', array_keys(config('xpro.plans'))),
            'max_uses' => 'nullable|integer|min:1',
            'expires_on' => 'nullable|date|after_or_equal:today',
            'note' => 'nullable|string|max:190',
        ], ['code.unique' => 'That code already exists.']);
        $c = Coupon::create($d + ['plans' => $d['plans'] ?? null]);
        Audit::log('coupon.created', $c, ['code' => $c->code, 'percent_off' => $c->percent_off]);
        return back()->with('success', "Code {$c->code} gives {$c->percent_off}% off.");
    }

    public function toggleCoupon(Coupon $coupon)
    {
        $coupon->update(['active' => ! $coupon->active]);
        Audit::log($coupon->active ? 'coupon.on' : 'coupon.off', $coupon, ['code' => $coupon->code]);
        return back();
    }
}
