@extends('site.layout', ['title' => 'SOLEDAYO X timer'])
@section('content')
<section class="wrap" style="display: flex; flex-wrap: wrap; gap: 48px; align-items: center; padding-top: 40px">
    <div style="flex: 1 1 480px; min-width: 0">
        <span class="eyebrow">SERVICE AND EVENT TIMER</span>
        <h1 style="font-size: 54px; margin-top: 20px">SOLEDAYO X keeps every service on time.</h1>
        <p class="lead" style="max-width: 560px">A countdown for the screen and the pulpit, a run sheet for every part of the service, and a phone remote, so the whole team knows how long is left. For Mac and Windows.</p>
        <div class="row" style="gap: 14px; margin-top: 24px">
            <a class="btn btn-gold btn-lg" href="#download">Download the free trial</a>
            <a class="btn btn-line btn-lg" href="#buy">See pricing</a>
        </div>
        <p class="dim" style="font-size: 14px; margin-top: 16px">{{ config('xpro.trial_days') }} days with every feature. No card needed to try.</p>
    </div>
    <div style="flex: 1 1 460px; min-width: 0">
        @if (file_exists(public_path('images/soledayo-x-screenshot.png')))
            <img src="{{ asset('images/soledayo-x-screenshot.png') }}" alt="SOLEDAYO X timer on a church screen" style="border-radius: 18px; border: 1px solid var(--line)">
        @else
            <div class="card" style="aspect-ratio: 16 / 10; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; background: #05070D">
                <div class="dim" style="letter-spacing: 3px; font-size: 14px">SERMON</div>
                <div style="font-size: 92px; font-weight: 700; color: var(--gold); line-height: 1.1">24:59</div>
                <div class="dim" style="font-size: 14px">Next: Altar call</div>
                <div class="dim" style="margin-top: 14px; font-size: 12px">Add a screenshot at public/images/soledayo-x-screenshot.png</div>
            </div>
        @endif
    </div>
</section>

<section class="wrap">
    <h2>Made for the way services run</h2>
    <p class="lead" style="max-width: 720px; margin-bottom: 28px">Named after Pastor Soledayo Ilemobayo, who was always mindful of time.</p>
    <div class="grid3">
        @foreach ([
            ['A countdown everyone can see', 'Big and clear on the projector or TV, with warning colours as time runs short, and a quiet reminder for the speaker.'],
            ['Run sheets for every service', 'Praise, sermon, offering, announcements: each part with its time. Templates for Sunday, midweek and special events.'],
            ['Control it from a phone', 'Start, pause, add a minute or move to the next part from any phone on the church Wi-Fi.'],
            ['Messages to the pulpit', 'Send a short note to the stage screen: "Wrap up", "5 minutes", or anything you type.'],
            ['See how services went', 'How long each part took against the plan, so next Sunday is easier to plan.'],
            ['Works with SOLEDAYO Xpro', 'Show the SOLEDAYO X countdown on the Xpro screens and stage display.'],
        ] as [$t, $d])
            <div class="card"><h3>{{ $t }}</h3><p class="muted" style="margin: 0; line-height: 1.55">{{ $d }}</p></div>
        @endforeach
    </div>
</section>

<section id="download" class="wrap">
    <h2>Download the free trial</h2>
    <p class="lead">Every feature for {{ config('xpro.trial_days') }} days. The trial starts when you first open SOLEDAYO X.</p>
    <div class="row" style="margin-top: 20px">
        @foreach ([['mac', 'Mac', $mac, 'macOS 11 or later · Apple silicon and Intel', '.dmg'], ['windows', 'Windows', $windows, 'Windows 10 and 11 · 64-bit', '.exe']] as [$slug, $name, $rel, $req, $ext])
            <div class="card" style="flex: 1 1 420px; display: flex; gap: 20px; align-items: center; flex-wrap: wrap">
                <div style="flex: 1 1 200px">
                    <div style="font-size: 20px; font-weight: 600">{{ $name }}</div>
                    <div class="dim" style="font-size: 14px">{{ $req }}@if ($rel) · Version {{ $rel->version }}@endif</div>
                </div>
                @if ($rel)
                    <a class="btn btn-gold" href="{{ route('timer.download', $slug) }}">Download {{ $ext }}</a>
                @else
                    <span class="pill pill-amber">Coming soon</span>
                @endif
            </div>
        @endforeach
    </div>
</section>

<section id="buy" class="wrap">
    <h2>Buy SOLEDAYO X</h2>
    <p class="lead" style="margin-bottom: 24px">Pay once and keep it. A year of updates is included; renew for more.</p>
    <div class="grid3">
        @foreach ($plans as $key => $p)
            @include('site.plan-card', ['key' => $key, 'p' => $p])
        @endforeach
    </div>
    <p class="dim" style="font-size: 14px; margin-top: 16px">Pay by card, bank transfer or USSD in naira through Paystack; international cards in dollars. Your licence key arrives by email straight away.</p>
</section>

<section class="wrap">
    <h2 style="font-size: 30px; margin-bottom: 18px">Questions</h2>
    <div class="grid2">
        <div><h3>Is SOLEDAYO X part of Xpro?</h3><p class="muted">No, it is its own app with its own licence. Many churches use both: Xpro for the words and media, SOLEDAYO X for the time.</p></div>
        <div><h3>What happens when the trial ends?</h3><p class="muted">Nothing is lost. SOLEDAYO X still opens; the screen shows a mark until you activate a licence.</p></div>
        <div><h3>Does it need the internet?</h3><p class="muted">Only to activate. After that it checks in now and then when it can and keeps working offline.</p></div>
        <div><h3>We changed laptops.</h3><p class="muted">Remove the old computer in your account and activate the new one. No need to pay again.</p></div>
    </div>
</section>
@endsection
