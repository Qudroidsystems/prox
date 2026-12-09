@extends('site.layout')
@section('content')
@php
    $latest = $changes->first();
    $icon = [
        'mic' => '<path d="M12 3a3 3 0 0 0-3 3v6a3 3 0 0 0 6 0V6a3 3 0 0 0-3-3z"/><path d="M19 11a7 7 0 0 1-14 0M12 18v3"/>',
        'book' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5M9 7h6"/>',
        'music' => '<path d="M9 18V5l11-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="17" cy="16" r="3"/>',
        'screens' => '<rect x="2" y="4" width="13" height="9" rx="1.5"/><rect x="9" y="11" width="13" height="9" rx="1.5"/>',
        'wand' => '<path d="m15 4 5 5L9 20H4v-5z"/><path d="m13 6 5 5"/>',
        'phone' => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
        'spark' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
        'doc' => '<path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h8M9 17h6"/>',
    ];
    $colors = ['mic' => '#6366F1', 'book' => '#8B5CF6', 'music' => '#EC4899', 'screens' => '#0EA5E9', 'wand' => '#F59E0B', 'phone' => '#10B981', 'spark' => '#A855F7', 'doc' => '#14B8A6'];
    $scenes = [
        ['said' => '…so turn with me to Romans chapter eight, verse twenty-eight, and read with me…', 'hit' => 'Romans chapter eight, verse twenty-eight', 'slide' => 0],
        ['said' => '…and the Greek word Paul uses here for love is agapē, a love that gives itself…', 'hit' => 'agapē', 'slide' => 1],
        ['said' => '…let us all stand on our feet as we sing Way Maker together…', 'hit' => 'Way Maker', 'slide' => 2],
    ];
@endphp

{{-- Hero: words on the left, SoleXpro working on the right --}}
<section class="hero">
    <div class="bg-grid"></div><div class="bg-light"></div>
    <div class="wrap hero-in">
        <div>
            <a class="eyebrow reveal" href="{{ route('changelog') }}"><span class="badge">{{ $version ? 'NEW' : 'SOON' }}</span>SoleXpro {{ $version ? 'v' . $version : '' }} · see what's new →</a>
            <h1 class="reveal" style="--d: .08s">Every <span class="rotator"><span class="on">verse</span><span>song</span><span>sermon</span><span>notice</span></span><br>on every screen,<br><span class="grad-text">right on time.</span></h1>
            <p class="lead reveal" style="--d: .16s">SoleXpro listens with your media team. It hears the verse the preacher names, cues it, and lets you send it live to the main screen, the stage, the LED wall and the stream, all from one laptop.</p>
            <div class="reveal" style="--d: .24s">@include('site.partials.os-buttons', ['product' => 'xpro'])</div>
            <div class="hero-note reveal" style="--d: .3s"><span>{{ config('xpro.trial_days') }}-day free trial</span><span>Every feature</span><span>No card needed</span></div>
        </div>

        <div class="demo reveal" style="--d: .2s" id="demo" data-scenes='@json($scenes)' aria-label="SoleXpro hears a verse being named, cues it and puts it on the screen">
            <div class="float-card a"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 3a3 3 0 0 0-3 3v6a3 3 0 0 0 6 0V6a3 3 0 0 0-3-3z"/><path d="M19 11a7 7 0 0 1-14 0"/></svg></span><span><b>Listening on the laptop</b><small>No internet needed</small></span></div>
            <div class="float-card b"><span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="2" y="4" width="13" height="9" rx="1.5"/><rect x="9" y="11" width="13" height="9" rx="1.5"/></svg></span><span><b>4 screens in step</b><small>Main · stage · LED · stream</small></span></div>
            <div class="demo-window">
                <div class="demo-bar"><i></i><i></i><i></i><span class="t">SOLEXPRO · SUNDAY SERVICE</span><span class="rec">LISTENING</span></div>
                <div class="demo-body">
                    <div class="demo-heard">
                        <div class="lbl">HEARD FROM THE PULPIT <span class="wave"><i></i><i></i><i></i><i></i><i></i></span></div>
                        <div class="said"></div>
                    </div>
                    <div class="demo-screen">
                        <span class="tag-live">● LIVE</span>
                        <div class="slide"><div class="big">And we know that all things work together for good to them that love God, to them who are the called according to his purpose.</div><div class="ref">ROMANS 8:28 · KJV</div></div>
                        <div class="slide"><div class="greek">ἀγάπη</div><div class="ref">AGAPĒ · G26 · SELF-GIVING LOVE</div></div>
                        <div class="slide"><div class="big">Way maker, miracle worker,<br>promise keeper, light in the darkness</div><div class="ref">WAY MAKER · VERSE 1</div></div>
                    </div>
                    <div class="demo-steps"><span class="chip">1 · HEARD</span><span class="chip">2 · CUED</span><span class="chip">3 · LIVE</span></div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Works with --}}
<div class="marquee-label">WORKS WITH WHAT YOUR CHURCH ALREADY USES</div>
<div class="marquee" aria-label="Works with OBS, vMix, PowerPoint, Keynote, PDF, SongSelect, OpenLyrics, ChordPro and EasyWorship">
    <div class="marquee-track">
        @foreach ([1, 2] as $copy)
            @foreach (['OBS', 'vMix', 'PowerPoint', 'Keynote', 'PDF', 'SongSelect', 'OpenLyrics', 'ChordPro', 'EasyWorship'] as $w)
                <span class="item" @if ($copy === 2) aria-hidden="true" @endif>{{ strtoupper($w) }}</span>
            @endforeach
        @endforeach
    </div>
</div>

{{-- How a Sunday flows --}}
<section>
    <div class="wrap">
        <div class="section-head center reveal">
            <span class="kicker">Your Sunday with SoleXpro</span>
            <h2>From Saturday's plan to Monday's notes</h2>
            <p class="lead">Built with church media teams, for a single volunteer with one laptop or a full team with LED walls.</p>
        </div>
        <div class="flow">
            @foreach ([
                ['Prepare', 'Build the service order, bring in songs from your old program and pick a look in Theme Studio.'],
                ['Rehearse', 'Run through with the band and the pulpit. Every slide waits in preview until you say so.'],
                ['Go live', 'SoleXpro hears the verses as they are preached and has them ready. One key sends them out.'],
                ['Share', 'Keep a transcript of the sermon and a short summary for the church, ready on Monday.'],
            ] as $i => [$t, $d])
                <div class="flow-step reveal" style="--d: {{ $i * .12 }}s"><div class="n">0{{ $i + 1 }}</div><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
            @endforeach
        </div>
    </div>
</section>

{{-- Features --}}
<section id="features" style="padding-top: 20px">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker">What it does</span>
            <h2>Made for the people behind the screens</h2>
            <p class="lead">Songs, scripture and media share one preview, one live screen and the same keys, so a new volunteer learns it in one rehearsal.</p>
        </div>
        <div class="bento">
            <div class="card feature wide reveal" style="--c: #6366F1">
                <div class="ic"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">{!! $icon['mic'] !!}</svg></div>
                <h3 style="margin-top: 18px">Scripture that follows the sermon</h3>
                <p>SoleXpro listens to the preacher and cues the verse as soon as it is named, ready for you to send live. It works on the laptop, with an online service as a sharper option.</p>
                <div class="art"><div class="art-wave">@for ($i = 0; $i < 48; $i++)<i style="animation-delay: -{{ ($i * 37 % 100) / 100 }}s"></i>@endfor</div></div>
            </div>
            <div class="card feature reveal" style="--d: .08s; --c: #8B5CF6">
                <div class="ic"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">{!! $icon['book'] !!}</svg></div>
                <h3 style="margin-top: 18px">Greek and Hebrew word studies</h3>
                <p>Strong's numbers, transliterations and root meanings, ready when the preacher says "the Greek word for love".</p>
                <div class="art art-greek">ἀγάπη <small>G26</small></div>
            </div>
            @foreach ([
                ['music', 'Songs that are quick to bring in', 'Bring your library from EasyWorship, SongSelect, OpenLyrics or ChordPro. Choose lines per slide and show a translation under each line.'],
                ['screens', 'Every screen at once', 'Main screen, stage display for the pulpit and band, LED walls split into zones, and a see-through lower third for the livestream.'],
            ] as $i => [$ic, $t, $d])
                <div class="card feature reveal" style="--d: {{ $i * .08 }}s; --c: {{ $colors[$ic] }}">
                    <div class="ic"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">{!! $icon[$ic] !!}</svg></div>
                    <h3 style="margin-top: 18px">{{ $t }}</h3><p>{{ $d }}</p>
                </div>
            @endforeach
            <div class="card feature reveal" style="--d: .16s; --c: #F59E0B">
                <div class="ic"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">{!! $icon['wand'] !!}</svg></div>
                <h3 style="margin-top: 18px">Theme Studio</h3>
                <p>Your own looks: fonts, outlines, shadows, moving backgrounds and where every line sits.</p>
                <div class="art art-swatches"><i style="background: linear-gradient(135deg, #6366F1, #8B5CF6)"></i><i style="background: linear-gradient(135deg, #EC4899, #F472B6)"></i><i style="background: linear-gradient(135deg, #F59E0B, #F97316)"></i><i style="background: linear-gradient(135deg, #10B981, #06B6D4)"></i></div>
            </div>
            @foreach ([
                ['phone', 'SOLEDAYO Connect for the team', 'The choir sends songs, ushers send announcements and the pastor messages the desk, all from their phones.'],
                ['spark', 'AI help on the desk', 'Find a verse from half a sentence, turn sermon notes into slides, translate lyrics and summarise the message.'],
                ['doc', 'Sermon transcripts', 'Keep what was preached as a transcript and export it as a PDF or text file for the church\'s notes.'],
            ] as $i => [$ic, $t, $d])
                <div class="card feature reveal" style="--d: {{ $i * .08 }}s; --c: {{ $colors[$ic] }}">
                    <div class="ic"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">{!! $icon[$ic] !!}</svg></div>
                    <h3 style="margin-top: 18px">{{ $t }}</h3><p>{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- One laptop, every screen --}}
<section style="padding-top: 20px">
    <div class="wrap">
        <div class="section-head center reveal">
            <span class="kicker">One laptop</span>
            <h2>Everything the church sees, from one place</h2>
            <p class="lead">Each screen gets the layout it needs, and they all move together the moment you press a key.</p>
        </div>
        <div class="hub reveal">
            <svg class="lines" viewBox="0 0 1000 420" preserveAspectRatio="none" aria-hidden="true">
                @foreach ([[300, 90], [300, 210], [300, 330]] as [$x, $y])
                    <path d="M500 210 C 420 210, 380 {{ $y }}, {{ $x }} {{ $y }}"/><path class="flowing" d="M500 210 C 420 210, 380 {{ $y }}, {{ $x }} {{ $y }}"/>
                @endforeach
                @foreach ([[700, 90], [700, 210], [700, 330]] as [$x, $y])
                    <path d="M500 210 C 580 210, 620 {{ $y }}, {{ $x }} {{ $y }}"/><path class="flowing" d="M500 210 C 580 210, 620 {{ $y }}, {{ $x }} {{ $y }}"/>
                @endforeach
            </svg>
            <div class="hub-grid">
                <div class="hub-col">
                    @foreach ([['Main screen', 'Projector or TV in the hall'], ['Stage display', 'Next slide and a clock for the pulpit'], ['LED wall', 'Split into zones, each with its own content']] as [$t, $d])
                        <div class="hub-node"><span class="s"><i></i></span><span><b>{{ $t }}</b><small>{{ $d }}</small></span></div>
                    @endforeach
                </div>
                <div class="hub-center">
                    <div class="laptop"><div class="lid"><div><i></i><i class="live"></i><i></i><i></i></div></div><div class="base"></div></div>
                    <p class="mono dim" style="margin-top: 18px">SoleXpro on the media desk</p>
                </div>
                <div class="hub-col">
                    @foreach ([['Livestream', 'A see-through lower third for OBS or vMix'], ['Phones', 'Remote, choir and ushers on the church Wi-Fi'], ['Second laptop', 'A second operator on the same screens']] as [$t, $d])
                        <div class="hub-node"><span class="s"><i></i></span><span><b>{{ $t }}</b><small>{{ $d }}</small></span></div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- What's new --}}
@if ($latest)
<section id="whats-new" style="padding-top: 20px">
    <div class="wrap">
        <div class="release">
            <div class="reveal">
                <span class="kicker">Release {{ $latest->version }}</span>
                <h2>What's new in SoleXpro {{ $latest->version }}</h2>
                @if ($latest->title)<p class="lead">{{ $latest->title }}</p>@endif
                <div class="row" style="margin-top: 22px">
                    <a class="btn btn-gold" href="{{ route('downloads') }}">Get {{ $latest->version }} <span class="arrow">→</span></a>
                    <a class="btn btn-line" href="{{ route('changelog') }}">All release notes</a>
                </div>
            </div>
            <div class="card reveal" style="--d: .1s">
                @forelse (array_slice(\App\Models\Release::noteLines($latest->notes), 0, 6) as $i => $line)
                    <div class="change"><span class="n">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span><span>{{ $line }}</span></div>
                @empty
                    <p class="muted" style="margin: 0">Fixes and improvements across the desk.</p>
                @endforelse
            </div>
        </div>
    </div>
</section>
@endif

{{-- Numbers --}}
<section style="padding-top: 20px">
    <div class="wrap">
        <div class="section-head reveal">
            <span class="kicker">SoleXpro so far</span>
            <h2>Growing one church at a time</h2>
        </div>
        <div class="numbers">
            @foreach ([['downloads', 'Downloads'], ['computers', 'Computers running'], ['churches', 'Licensed churches'], ['visitors', 'Visitors this month']] as $i => [$k, $label])
                <div class="reveal" style="--d: {{ $i * .08 }}s"><div class="v" @if ($stats[$k] !== null) data-count="{{ $stats[$k] }}" @endif>{{ $stats[$k] === null ? '—' : 0 }}</div><div class="k">{{ $label }}</div></div>
            @endforeach
        </div>
    </div>
</section>

{{-- SOLEDAYO X --}}
<section style="padding-top: 20px">
    <div class="wrap">
        <div class="card timer-card reveal">
            <div class="clock" data-countdown="1499"><div class="mono" style="opacity: .6">Sermon</div><div class="time">24:59</div><div class="mono" style="opacity: .6">Next · Altar call</div><span class="bar"></span></div>
            <div>
                <span class="kicker">Also from us</span>
                <h2 style="font-size: 32px">SOLEDAYO X keeps the service on time</h2>
                <p class="muted" style="margin: 0 0 20px; font-size: 16px">A countdown for the screen and the pulpit, run sheets for every service and a phone remote. Its own app, with its own free trial.</p>
                <a class="btn btn-line" href="{{ route('timer') }}">Discover SOLEDAYO X <span class="arrow">→</span></a>
            </div>
        </div>
    </div>
</section>

{{-- Questions --}}
<section id="faq">
    <div class="wrap" style="max-width: 900px">
        <div class="section-head reveal"><span class="kicker">Questions</span><h2>Good to know</h2></div>
        <div class="reveal">
        @include('site.partials.faq', ['faq' => [
            ['Does SoleXpro need the internet during the service?', 'No. Activating a licence needs the internet once. After that SoleXpro checks in when it can and keeps working offline for months, so a church without internet on Sunday is never stopped.'],
            ['Does verse detection send the sermon anywhere?', 'Not unless you choose to. Detection runs on the laptop by default. You can switch on an online transcription service for sharper results, using your own key.'],
            ['Can we bring our songs from another program?', 'Yes. Import an EasyWorship library, SongSelect lyrics files, OpenLyrics or ChordPro files, or paste plain text. PowerPoint, Keynote and PDF files come in as slides.'],
            ['Mac and Windows on one licence?', 'Yes. A licence counts computers, whichever system they run. Standard covers 2 computers and Pro covers 3.'],
            ['What happens when the trial ends?', 'Nothing is lost. You can still open and prepare everything, and the screens show a small mark until you activate a licence.'],
            ['We changed laptops. Do we pay again?', 'No. Remove the old computer in your account on this website, or deactivate it in SoleXpro, then activate the new one.'],
        ]])
        </div>
    </div>
</section>

{{-- Call to action --}}
<section style="padding-top: 0">
    <div class="wrap">
        <div class="cta reveal">
            <div>
                <span class="kicker">Ready when you are</span>
                <h2 style="margin: 0">Try it this Sunday</h2>
                <p class="muted" style="margin: 8px 0 0">Free for {{ config('xpro.trial_days') }} days on Mac and Windows. Buy when you are ready and activate the same app.</p>
            </div>
            <div class="row">
                <a class="btn btn-gold btn-lg" href="{{ route('downloads') }}">Download SoleXpro <span class="arrow">→</span></a>
                <a class="btn btn-line btn-lg" href="{{ route('pricing') }}">See pricing</a>
            </div>
        </div>
    </div>
</section>
@endsection
