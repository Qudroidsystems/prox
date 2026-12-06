<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Activation;
use App\Models\License;
use App\Models\Order;
use App\Models\Release;
use App\Models\Trial;
use App\Models\Customer;
use App\Mail\LicenseKeyMail;
use App\Support\Licensing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** In the church console: SOLEDAYO Xpro sales, licences, trials and the versions to download (permission licences.manage). */
class SalesController extends Controller
{
    public function dashboard()
    {
        $paid = Order::where('status', 'paid');
        return view('sales.overview', [
            'stats' => [
                'Xpro licences sold' => (clone $paid)->whereIn('plan', array_keys(Licensing::plans('xpro', false)))->count(),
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
        return back()->with('success', "Licence {$l->key} made for {$u->email} and emailed.");
    }

    public function setStatus(Request $r, License $license)
    {
        $d = $r->validate(['status' => 'required|in:active,revoked,refunded']);
        $license->update(['status' => $d['status']]);
        return back()->with('success', "{$license->key} is now {$d['status']}.");
    }

    /** Frees every computer of a licence (the customer lost access to their old laptops). */
    public function resetComputers(License $license)
    {
        $license->activations()->whereNull('deactivated_at')->update(['deactivated_at' => now()]);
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
        return view('sales.versions', ['releases' => Release::latest()->get()]);
    }

    public function addRelease(Request $r)
    {
        $d = $r->validate([
            'product' => 'required|in:' . implode(',', array_keys(config('xpro.products'))),
            'platform' => 'required|in:macos,windows',
            'version' => ['required', 'string', 'max:20', 'regex:/^\d+\.\d+\.\d+$/'],
            'url' => 'required|url|max:250',
            'notes' => 'nullable|string|max:5000',
        ], ['version.regex' => 'Write the version as 1.2.0.']);
        Release::create($d + ['published' => true]);
        return back()->with('success', Licensing::productName($d['product']) . " {$d['version']} for " . ($d['platform'] === 'macos' ? 'Mac' : 'Windows') . ' is published.');
    }

    public function toggleRelease(Release $release)
    {
        $release->update(['published' => ! $release->published]);
        return back();
    }
}
