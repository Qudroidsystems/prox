@extends('site.layout')
@section('content')
<section class="wrap" style="display: flex; flex-wrap: wrap; gap: 48px; align-items: center; padding-top: 40px">
    <div style="flex: 1 1 480px; min-width: 0">
        <span class="eyebrow">CHURCH PRESENTATION SOFTWARE</span>
        <h1 style="font-size: 58px; margin-top: 20px">Songs, scripture and media on every screen, beautifully.</h1>
        <p class="lead" style="max-width: 560px">SOLEDAYO Xpro runs the screens for your services: lyrics, Bible verses, videos, the stage display for the pulpit and band, LED walls and the livestream. For Mac and Windows.</p>
        <div class="row" style="gap: 14px; margin-top: 24px">
            <a class="btn btn-gold btn-lg" href="{{ route('pricing') }}#download">Download the free trial</a>
            <a class="btn btn-line btn-lg" href="{{ route('pricing') }}">See pricing</a>
        </div>
        <p class="dim" style="font-size: 14px; margin-top: 16px">{{ config('xpro.trial_days') }} days with every feature. No card needed to try.</p>
    </div>
    <div style="flex: 1 1 520px; min-width: 0">
        {{-- Put a screenshot of the app at public/images/xpro-screenshot.png --}}
        @if (file_exists(public_path('images/xpro-screenshot.png')))
            <img src="{{ asset('images/xpro-screenshot.png') }}" alt="SOLEDAYO Xpro on a church media desk" style="border-radius: 18px; border: 1px solid var(--line)">
        @else
            <div class="card" style="aspect-ratio: 16 / 10; display: flex; align-items: center; justify-content: center; text-align: center; background: linear-gradient(135deg, #1B2A4A, #3A2A7A)">
                <div><div style="font-size: 22px; font-weight: 600">Amazing grace, how sweet the sound</div><div class="dim" style="margin-top: 10px; font-size: 13px">Add a screenshot at public/images/xpro-screenshot.png</div></div>
            </div>
        @endif
    </div>
</section>

<section id="features" class="wrap">
    <h2>Everything a media team needs on Sunday</h2>
    <p class="lead" style="max-width: 720px; margin-bottom: 28px">Built with church media teams, for services that run with a few volunteers and one laptop, or a full team with LED walls.</p>
    <div class="grid3">
        @foreach ([
            ['Lyrics that follow the singing', 'The live slide moves with the worship leader. Your song library, arrangements and themes.'],
            ['Scripture as the pastor preaches', 'It hears the verses named and puts them up. Several Bible versions side by side.'],
            ['Every screen at once', 'Main screen, stage display for the pulpit and band, LED walls split into zones, and the livestream.'],
            ['Several operators, one service', 'One laptop for songs, one for scripture, both on the same screens. Roles for every volunteer.'],
            ['Connect app for the team', 'The choir sends songs, ushers send announcements and the pastor messages the media desk, from their phones.'],
            ['Templates, motion and AI help', 'Ready-made looks with animated entrances, moving backgrounds, name tags, and sermon notes turned into slides.'],
        ] as [$t, $d])
            <div class="card"><h3>{{ $t }}</h3><p class="muted" style="margin: 0; line-height: 1.55">{{ $d }}</p></div>
        @endforeach
    </div>
</section>

<section class="wrap">
    <div class="card" style="display: flex; flex-wrap: wrap; gap: 32px; align-items: center">
        <div style="flex: 0 1 260px; text-align: center; background: #05070D; border-radius: 14px; padding: 22px">
            <div class="dim" style="letter-spacing: 3px; font-size: 12px">SERMON</div>
            <div style="font-size: 56px; font-weight: 700; color: var(--gold); line-height: 1.1">24:59</div>
            <div class="dim" style="font-size: 12px">Next: Altar call</div>
        </div>
        <div style="flex: 1 1 380px">
            <span class="eyebrow">ALSO FROM SOLEDAYO</span>
            <h2 style="margin-top: 14px">SOLEDAYO X, the service timer</h2>
            <p class="lead" style="margin: 0 0 18px">A countdown for the screen and the pulpit, run sheets for every service and a phone remote. Its own app and licence, with its own free trial.</p>
            <a class="btn btn-line" href="{{ route('timer') }}">Discover SOLEDAYO X</a>
        </div>
    </div>
</section>

<section class="wrap">
    <h2 style="margin-bottom: 24px">From download to Sunday</h2>
    <div class="grid3">
        <div style="border-top: 3px solid var(--gold); padding-top: 16px"><b style="color: var(--gold)">1 · DOWNLOAD</b><p class="muted">Get Xpro for Mac or Windows. The trial starts the first time you open it, with every feature for {{ config('xpro.trial_days') }} days.</p></div>
        <div style="border-top: 3px solid var(--gold); padding-top: 16px"><b style="color: var(--gold)">2 · BUY</b><p class="muted">Choose a licence and pay by card, bank transfer or USSD. Your licence key arrives by email and in your account.</p></div>
        <div style="border-top: 3px solid var(--gold); padding-top: 16px"><b style="color: var(--gold)">3 · ACTIVATE</b><p class="muted">In Xpro, press Activate and enter the key. No reinstall: the trial becomes the full version, and it keeps working offline.</p></div>
    </div>
</section>

<section class="wrap">
    <div class="card" style="background: linear-gradient(120deg, #17130A, #0D1322 60%); border-color: #3A2F18; display: flex; flex-wrap: wrap; gap: 24px; align-items: center">
        <div style="flex: 1 1 420px"><h2>Try it this Sunday</h2><p class="lead" style="margin: 0">Free for {{ config('xpro.trial_days') }} days on Mac and Windows. No card needed.</p></div>
        <a class="btn btn-gold btn-lg" href="{{ route('pricing') }}#download">Download the free trial</a>
    </div>
</section>
@endsection
