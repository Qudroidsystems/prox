<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;

use App\Models\Activation;
use App\Models\Release;
use Illuminate\Http\Request;

class CustomerAccountController extends Controller
{
    public function show(Request $r)
    {
        $u = $r->user('customer');
        return view('site.account', [
            'customer' => $u,
            'licenses' => $u->licenses()->with(['activations' => fn ($q) => $q->whereNull('deactivated_at')->orderByDesc('last_seen_at')])->latest()->get(),
            'orders' => $u->orders()->where('status', 'paid')->latest()->get(),
            'mac' => Release::newest('macos'),
            'windows' => Release::newest('windows'),
            'timerMac' => Release::newest('macos', 'timer'),
            'timerWindows' => Release::newest('windows', 'timer'),
        ]);
    }

    /** Frees a computer's place on one of my licences. */
    public function removeComputer(Request $r, Activation $activation)
    {
        abort_unless($activation->license->customer_id === $r->user('customer')->id, 403);
        $activation->update(['deactivated_at' => now()]);
        return back()->with('notice', "“{$activation->machine_name}” was removed. Its place is free for another computer.");
    }

    public function update(Request $r)
    {
        $d = $r->validate(['name' => 'required|string|max:120', 'church' => 'nullable|string|max:160', 'country' => 'nullable|string|max:60', 'phone' => 'nullable|string|max:40']);
        $r->user('customer')->update($d);
        return back()->with('notice', 'Your details are saved.');
    }
}
