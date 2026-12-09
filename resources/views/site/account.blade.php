@extends('site.layout', ['title' => 'My account'])
@section('content')
<div class="wrap side" style="padding-bottom: 40px">
    <nav>
        <a class="on" href="#licences">Licences</a>
        <a href="#downloads">Downloads</a>
        <a href="#invoices">Invoices</a>
        <a href="#details">Church details</a>
    </nav>
    <main>
        <h1 id="licences" style="font-size: 32px; margin: 0">Your licences</h1>
        @forelse ($licenses as $l)
            <div class="card" style="display: flex; flex-direction: column; gap: 18px">
                <div style="display: flex; flex-wrap: wrap; gap: 16px; align-items: center">
                    <div style="flex-grow: 1">
                        <div class="dim" style="font-size: 13px; letter-spacing: 1px">{{ strtoupper($l->productName()) }}{{ $l->planName() !== $l->productName() ? ' · ' . strtoupper($l->planName()) : '' }} LICENCE
                            @if ($l->status !== 'active')<span class="pill pill-red">{{ $l->status }}</span>@endif
                        </div>
                        <div class="key" style="font-size: 24px; margin-top: 4px">{{ $l->key }}</div>
                    </div>
                    <a class="btn btn-line btn-sm" href="{{ route('buy', \App\Support\Licensing::renewalPlan($l->product)) }}">Renew updates</a>
                </div>
                <div class="stats">
                    <div class="stat"><span class="dim">Bought</span><b>{{ $l->created_at->format('j M Y') }}</b></div>
                    <div class="stat"><span class="dim">Updates until</span><b>{{ $l->updates_until?->format('j M Y') ?? '—' }}</b></div>
                    <div class="stat"><span class="dim">Computers</span><b>{{ $l->activations->count() }} of {{ $l->seats }} in use</b></div>
                </div>
                <div>
                    <b>Activated computers</b>
                    @if ($l->activations->isEmpty())
                        <p class="muted">None yet. In {{ $l->productName() }}, press <b>Activate</b> and enter the key above.</p>
                    @else
                        <div class="table" style="margin-top: 10px">
                            <table>
                                <tr><th>Computer</th><th>System</th><th>Last seen</th><th></th></tr>
                                @foreach ($l->activations as $a)
                                    <tr>
                                        <td>{{ $a->machine_name ?: 'Computer' }}</td>
                                        <td class="muted">{{ $a->platformLabel() }}@if ($a->app_version) · version {{ $a->app_version }}@endif</td>
                                        <td class="muted">{{ $a->last_seen_at?->diffForHumans() ?? '—' }}</td>
                                        <td style="text-align: right">
                                            <form method="post" action="{{ route('site.account.computer', $a) }}" onsubmit="return confirm('Remove this computer? The app on it goes back to trial mode the next time it checks in.')">
                                                @csrf @method('delete')
                                                <button class="btn btn-red btn-sm">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </table>
                        </div>
                        <p class="dim" style="font-size: 13px">Removing a computer frees its place for another one.</p>
                    @endif
                </div>
            </div>
        @empty
            <div class="card">
                <p class="muted" style="margin-top: 0">You have no licence yet. Try SoleXpro or the SOLEDAYO X timer free for {{ config('xpro.trial_days') }} days, then buy when you are ready.</p>
                <a class="btn btn-gold" href="{{ route('pricing') }}">See pricing</a>
            </div>
        @endforelse

        <div id="downloads" class="card">
            <b style="font-size: 18px">Downloads</b>
            <div class="row" style="gap: 12px; margin-top: 14px">
                @if ($mac)<a class="btn btn-gold" href="{{ route('download', 'mac') }}">SoleXpro {{ $mac->version }} for Mac</a>@endif
                @if ($windows)<a class="btn btn-gold" href="{{ route('download', 'windows') }}">SoleXpro {{ $windows->version }} for Windows</a>@endif
                @if ($timerMac)<a class="btn btn-line" href="{{ route('timer.download', 'mac') }}">SOLEDAYO X {{ $timerMac->version }} for Mac</a>@endif
                @if ($timerWindows)<a class="btn btn-line" href="{{ route('timer.download', 'windows') }}">SOLEDAYO X {{ $timerWindows->version }} for Windows</a>@endif
                @if (! $mac && ! $windows && ! $timerMac && ! $timerWindows)<span class="muted">The downloads will appear here.</span>@endif
            </div>
        </div>

        <div id="invoices" class="card">
            <b style="font-size: 18px">Invoices</b>
            @forelse ($orders as $o)
                <div style="display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; padding: 12px 0; border-top: 1px solid var(--line); margin-top: 10px">
                    <span>{{ \App\Support\Licensing::productName(\App\Support\Licensing::productOf($o->plan)) }} · {{ config("xpro.plans.{$o->plan}.name", $o->plan) }}</span>
                    <span class="muted">{{ $o->paid_at?->format('j M Y') }} · {{ $o->price() }} · {{ $o->reference }}</span>
                </div>
            @empty
                <p class="muted">No payments yet.</p>
            @endforelse
        </div>

        <div id="details" class="card">
            <b style="font-size: 18px">Church details</b>
            <form method="post" action="{{ route('site.account.update') }}" style="margin-top: 14px">
                @csrf @method('put')
                <div class="grid2" style="gap: 0 18px">
                    <div class="field"><label for="name">Your name</label><input id="name" name="name" value="{{ old('name', $customer->name) }}" required></div>
                    <div class="field"><label for="church">Church or ministry (shown on your licence)</label><input id="church" name="church" value="{{ old('church', $customer->church) }}"></div>
                    <div class="field"><label for="country">Country</label><input id="country" name="country" value="{{ old('country', $customer->country) }}"></div>
                    <div class="field"><label for="phone">Phone</label><input id="phone" name="phone" value="{{ old('phone', $customer->phone) }}"></div>
                </div>
                <button class="btn btn-line">Save</button>
            </form>
        </div>
    </main>
</div>
@endsection
