@extends('site.layout', ['title' => 'Pricing and download'])
@section('content')
<section id="download" class="wrap" style="padding-top: 24px">
    <h1>Download the free trial</h1>
    <p class="lead">Every feature for {{ config('xpro.trial_days') }} days. The trial starts when you first open Xpro. Buy any time and activate the same app.</p>
    <div class="row" style="margin-top: 20px">
        @foreach ([['mac', 'Mac', $mac, 'macOS 11 or later · Apple silicon and Intel', '.dmg'], ['windows', 'Windows', $windows, 'Windows 10 and 11 · 64-bit', '.exe']] as [$slug, $name, $rel, $req, $ext])
            <div class="card" style="flex: 1 1 420px; display: flex; gap: 20px; align-items: center; flex-wrap: wrap">
                <div style="flex: 1 1 200px">
                    <div style="font-size: 20px; font-weight: 600">{{ $name }}</div>
                    <div class="dim" style="font-size: 14px">{{ $req }}@if ($rel) · Version {{ $rel->version }}@endif</div>
                </div>
                @if ($rel)
                    <a class="btn btn-gold" href="{{ route('download', $slug) }}">Download {{ $ext }}</a>
                @else
                    <span class="pill pill-amber">Coming soon</span>
                @endif
            </div>
        @endforeach
    </div>
    <p class="dim" style="font-size: 14px">Also free: the SOLEDAYO Connect app for the choir, ushers and pastor, and the church server for your own hosting.</p>
</section>

<section class="wrap">
    <h2>Buy SOLEDAYO Xpro</h2>
    <p class="lead" style="margin-bottom: 24px">Pay once and keep it. Each licence includes a year of updates; renew for more.</p>
    <div class="grid3">
        @foreach ($plans as $key => $p)
            <div @class(['card', 'plan', 'featured' => ! empty($p['featured'])])>
                <div style="display: flex; justify-content: space-between; align-items: center">
                    <b style="letter-spacing: 1px; color: {{ ! empty($p['featured']) ? 'var(--gold)' : 'var(--muted)' }}">{{ strtoupper($p['name']) }}</b>
                    @if (! empty($p['featured']))<span class="pill" style="background: var(--gold); color: #0B0F18">Most churches</span>@endif
                </div>
                <div><span class="price">{{ $p['ngn'] > 0 ? '₦' . number_format($p['ngn']) : 'Price soon' }}</span> <span class="dim">{{ ! empty($p['renewal']) ? 'a year' : 'once' }}</span></div>
                @if ($p['usd'] > 0)<div class="dim" style="font-size: 14px">or ${{ number_format($p['usd']) }} outside Nigeria</div>@endif
                <ul>@foreach ($p['features'] as $f)<li>{{ $f }}</li>@endforeach</ul>
                <a @class(['btn', 'btn-gold' => ! empty($p['featured']), 'btn-line' => empty($p['featured'])]) href="{{ route('buy', $key) }}">{{ ! empty($p['renewal']) ? 'Renew updates' : 'Buy ' . $p['name'] }}</a>
            </div>
        @endforeach
    </div>
    <p class="dim" style="font-size: 14px; margin-top: 16px">Pay by card, bank transfer or USSD in naira through Paystack; international cards in dollars. Your licence key arrives by email straight away.</p>
</section>

<section id="faq" class="wrap">
    <h2 style="font-size: 30px; margin-bottom: 18px">Questions</h2>
    <div class="grid2">
        <div><h3>What happens when the trial ends?</h3><p class="muted">Nothing is lost. You can still open and prepare everything; the screens show a watermark until you activate a licence.</p></div>
        <div><h3>Does it need the internet on Sunday?</h3><p class="muted">No. Activation needs the internet once; after that Xpro checks in now and then when it can, and keeps working offline.</p></div>
        <div><h3>We changed laptops. Do we pay again?</h3><p class="muted">No. Remove the old computer in your account (or deactivate it in Xpro) and activate the new one.</p></div>
        <div><h3>Mac and Windows on one licence?</h3><p class="muted">Yes. A licence counts computers, whichever system they run.</p></div>
    </div>
</section>
@endsection
