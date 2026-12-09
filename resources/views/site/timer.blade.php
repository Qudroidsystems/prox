@extends('site.layout', ['title' => 'SOLEDAYO X timer', 'description' => 'SOLEDAYO X: a service and event timer for the screen, the pulpit and a phone remote.'])
@section('content')
<section class="hero">
    <div class="bg-grid"></div><div class="bg-light"></div>
    <div class="wrap hero-in">
        <div>
            <span class="eyebrow reveal"><span class="dot"></span>Service and event timer{{ $version ? ' · v' . $version : '' }}</span>
            <h1 class="reveal" style="--d: .08s">SOLEDAYO X keeps every service <span class="grad-text">on time.</span></h1>
            <p class="lead reveal" style="--d: .16s">A countdown for the screen and the pulpit, a run sheet for every part of the service, and a phone remote, so the whole team knows how long is left. For Mac and Windows.</p>
            <div id="download" class="reveal" style="--d: .24s">@include('site.partials.os-buttons', ['product' => 'timer'])</div>
            <div class="hero-note reveal" style="--d: .3s"><span>{{ config('xpro.trial_days') }}-day free trial</span><span>No card needed</span></div>
        </div>
        <div class="reveal" style="--d: .2s">
            @if (file_exists(public_path('images/soledayo-x-screenshot.png')))
                <img src="{{ asset('images/soledayo-x-screenshot.png') }}" alt="SOLEDAYO X timer on a church screen" style="border-radius: 18px; border: 1px solid var(--line); box-shadow: var(--shadow)">
            @else
                <div class="demo-window" style="position: relative">
                    <div class="demo-bar"><i></i><i></i><i></i><span class="t">SOLEDAYO X · SUNDAY SERVICE</span></div>
                    <div style="padding: 16px">
                        <div class="clock" data-countdown="1499" style="padding: 54px 20px"><div class="mono" style="opacity: .6">Sermon</div><div class="time" style="font-size: 110px">24:59</div><div class="mono" style="opacity: .6">Next · Altar call</div><span class="bar"></span></div>
                        <div class="demo-steps" style="margin-top: 14px"><span class="chip">PRAISE ✓</span><span class="chip">OFFERING ✓</span><span class="chip on">SERMON</span><span class="chip">ALTAR CALL</span></div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>

<section>
    <div class="wrap">
        <div class="section-head">
            <span class="kicker">Made for the way services run</span>
            <h2>Time, kept kindly</h2>
            <p class="lead">Named after Pastor Soledayo Ilemobayo, who was always mindful of time.</p>
        </div>
        <div class="grid3">
            @foreach ([
                ['A countdown everyone can see', 'Big and clear on the projector or TV, with warnings as time runs short, and a quiet reminder for the speaker.'],
                ['Run sheets for every service', 'Praise, sermon, offering, announcements: each part with its time. Templates for Sunday, midweek and special events.'],
                ['Control it from a phone', 'Start, pause, add a minute or move to the next part from any phone on the church Wi-Fi.'],
                ['Messages to the pulpit', 'Send a short note to the stage screen: "Wrap up", "5 minutes", or anything you type.'],
                ['See how services went', 'How long each part took against the plan, so next Sunday is easier to plan.'],
                ['Works with SoleXpro', 'Show the SOLEDAYO X countdown on the SoleXpro screens and stage display.'],
            ] as [$t, $d])
                <div class="card feature reveal" style="min-height: 0"><h3 style="margin-top: 0">{{ $t }}</h3><p>{{ $d }}</p></div>
            @endforeach
        </div>
    </div>
</section>

<section id="buy">
    <div class="wrap">
        <div class="section-head"><span class="kicker">Pricing</span><h2>Buy SOLEDAYO X</h2><p class="lead">Pay once and keep it. A year of updates is included; renew for more.</p></div>
        <div class="grid3">
            @foreach ($plans as $key => $p)
                @include('site.plan-card', ['key' => $key, 'p' => $p])
            @endforeach
        </div>
    </div>
</section>

<section>
    <div class="wrap" style="max-width: 920px">
        <span class="kicker">Questions</span>
        <h2 style="margin-bottom: 22px">About SOLEDAYO X</h2>
        @include('site.partials.faq', ['faq' => [
            ['Is SOLEDAYO X part of SoleXpro?', 'No, it is its own app with its own licence. Many churches use both: SoleXpro for the words and media, SOLEDAYO X for the time.'],
            ['What happens when the trial ends?', 'Nothing is lost. SOLEDAYO X still opens; the screen shows a mark until you activate a licence.'],
            ['Does it need the internet?', 'Only to activate. After that it checks in now and then when it can and keeps working offline.'],
            ['We changed laptops.', 'Remove the old computer in your account and activate the new one. No need to pay again.'],
        ]])
    </div>
</section>
@endsection
