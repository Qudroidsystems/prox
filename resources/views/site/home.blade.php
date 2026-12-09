@extends('site.layout')
@section('content')
@php
    $n = fn ($v) => $v === null ? '—' : number_format($v);
    $latest = $changes->first();
    $icon = [
        'mic' => '<path d="M12 3a3 3 0 0 0-3 3v6a3 3 0 0 0 6 0V6a3 3 0 0 0-3-3z"/><path d="M19 11a7 7 0 0 1-14 0M12 18v3"/>',
        'book' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5M9 7h6"/>',
        'music' => '<path d="M9 18V5l11-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="17" cy="16" r="3"/>',
        'screens' => '<rect x="2" y="4" width="13" height="9" rx="1.5"/><rect x="9" y="11" width="13" height="9" rx="1.5"/>',
        'wand' => '<path d="m15 4 5 5L9 20H4v-5z"/><path d="m13 6 5 5"/>',
        'phone' => '<rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/>',
        'spark' => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M6 18l2.5-2.5M15.5 8.5 18 6"/>',
        'stream' => '<circle cx="12" cy="12" r="2"/><path d="M16.2 7.8a6 6 0 0 1 0 8.4M7.8 16.2a6 6 0 0 1 0-8.4M19 5a10 10 0 0 1 0 14M5 19A10 10 0 0 1 5 5"/>',
        'doc' => '<path d="M6 2h9l5 5v15H6z"/><path d="M14 2v6h6M9 13h8M9 17h6"/>',
    ];
@endphp

{{-- Hero --}}
<section class="hero">
    <div class="wrap">
        <a class="eyebrow" href="{{ route('changelog') }}"><span class="dot"></span>SoleXpro {{ $version ? 'v' . $version : '' }} {{ $version ? 'is out' : 'coming soon' }} →</a>
        <h1>Every word, on every screen. <em>Right on time.</em></h1>
        <p class="lead">SoleXpro is the presentation desk for your church: songs, scripture that follows the sermon, media, stage display, LED walls and the livestream, all from one laptop. Nothing reaches the screen until you have seen it.</p>
        @include('site.partials.os-buttons', ['product' => 'xpro'])
        <div class="hero-note">{{ config('xpro.trial_days') }}-day free trial · every feature · no card needed</div>

        {{-- A drawing of the operator desk (replace with a real screenshot at public/images/xpro-screenshot.png). --}}
        @if (file_exists(public_path('images/xpro-screenshot.png')))
            <img class="window" src="{{ asset('images/xpro-screenshot.png') }}" alt="SoleXpro's operator desk with preview and live screens">
        @else
            <div class="window" role="img" aria-label="The SoleXpro operator desk: a song list, the preview and the live screen">
                <div class="window-bar"><i></i><i></i><i></i><span class="t">SOLEXPRO · SUNDAY SERVICE</span></div>
                <div class="window-body">
                    <div>
                        <div class="pane-label">SERVICE ORDER</div>
                        @foreach (['Welcome loop', 'Way Maker', 'Great Are You Lord', 'Announcements', 'Sermon: Romans 8', 'Altar call'] as $i => $item)
                            <div @class(['list-row', 'on' => $i === 4])>{{ $item }}</div>
                        @endforeach
                    </div>
                    <div>
                        <div class="pane-label">PREVIEW <span class="tag">CUED</span></div>
                        <div class="screen"><div class="verse">For I am persuaded, that neither death, nor life… shall be able to separate us from the love of God.</div><div class="ref">ROMANS 8:38–39 · KJV</div></div>
                        <div class="pane-label" style="margin-top: 14px">HEARD JUST NOW</div>
                        <div class="list-row" style="background: #151515">“…turn with me to Romans chapter eight, verse thirty-eight…”</div>
                    </div>
                    <div>
                        <div class="pane-label">LIVE <span class="tag live">● ON SCREEN</span></div>
                        <div class="screen live"><div class="verse">And we know that all things work together for good to them that love God.</div><div class="ref">ROMANS 8:28 · KJV</div></div>
                        <div class="pane-label" style="margin-top: 14px">OUTPUTS</div>
                        <div class="row" style="gap: 6px"><span class="tag">MAIN</span><span class="tag">STAGE</span><span class="tag">LED WALL</span><span class="tag">STREAM</span></div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</section>

{{-- Works with --}}
<div class="strip">
    <div class="wrap">
        <span class="label">WORKS WITH</span>
        @foreach (['OBS', 'vMix', 'PowerPoint', 'Keynote', 'PDF', 'SongSelect', 'OpenLyrics', 'ChordPro', 'EasyWorship'] as $w)
            <span class="item">{{ strtoupper($w) }}</span>
        @endforeach
    </div>
</div>

{{-- Features --}}
<section id="features">
    <div class="wrap">
        <div class="section-head">
            <span class="kicker">The desk</span>
            <h2>One desk for everything on the screens</h2>
            <p class="lead">Songs, scripture and media share the same preview, the same live screen and the same keys. Built with church media teams, for a volunteer with one laptop or a full team with LED walls.</p>
        </div>
        <div class="bento">
            @foreach ([
                ['mic', 'Scripture that follows the sermon', 'SoleXpro listens to the preacher and cues the verse as it is named, ready for you to send live. It works on the laptop, with an online service as a sharper option.', true],
                ['book', 'Greek and Hebrew word studies', 'Strong\'s numbers, transliterations and root meanings, ready to show when the preacher says "the Greek word for love".', false],
                ['music', 'Songs that are quick to bring in', 'Bring your library from EasyWorship, SongSelect, OpenLyrics or ChordPro. Choose lines per slide and show a translation under each line.', false],
                ['screens', 'Every screen at once', 'Main screen, stage display for the pulpit and band, LED walls split into zones, and a see-through lower third for the livestream.', false],
                ['wand', 'Theme Studio', 'Design your own looks: fonts, shadows, outlines, backgrounds that move, and the position of every line, saved for every service.', false],
                ['phone', 'SOLEDAYO Connect for the team', 'The choir sends songs, ushers send announcements and the pastor messages the desk, all from their phones.', false],
                ['spark', 'AI help on the desk', 'Find a verse from half a sentence, turn sermon notes into slides, and get a short summary of the message for the church.', false],
                ['doc', 'Sermon transcripts', 'Keep what was preached as a transcript and export it as a PDF or text file for the church\'s notes.', false],
            ] as [$ic, $t, $d, $wide])
                <div @class(['card', 'feature', 'wide' => $wide])>
                    <div class="ic"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round">{!! $icon[$ic] !!}</svg></div>
                    <h3 style="margin-top: 18px">{{ $t }}</h3>
                    <p>{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- What's new (from the newest version's notes, written in the console) --}}
@if ($latest)
<section id="whats-new" style="padding-top: 20px">
    <div class="wrap">
        <div class="release">
            <div>
                <span class="kicker">Release {{ $latest->version }}{{ $latest->channel === 'beta' ? ' · beta' : '' }}</span>
                <h2>What's new in SoleXpro {{ $latest->version }}</h2>
                @if ($latest->title)<p class="lead">{{ $latest->title }}</p>@endif
                <div class="row" style="margin-top: 22px">
                    <a class="btn btn-line" href="{{ route('changelog') }}">All release notes</a>
                    <a class="btn btn-gold" href="{{ route('downloads') }}">Get {{ $latest->version }}</a>
                </div>
            </div>
            <div class="card">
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

{{-- What the screen states mean --}}
<section>
    <div class="wrap">
        <div class="section-head">
            <span class="kicker">Safe on Sunday</span>
            <h2>If it's white, it's on screen.</h2>
            <p class="lead">Every state on the desk means one thing. Only what is live is bright, so a glance tells the operator what the church is seeing.</p>
        </div>
        <div class="states">
            @foreach ([['#FFFFFF', 'Live', 'On the screens and the stream now.'], ['#8A8A8A', 'Preview', 'Cued and safe to change.'], ['#3A3A3A', 'Clear', 'Words off, background stays.'], ['#1A1A1A', 'Black', 'Everything off, ready.'], ['repeating-linear-gradient(90deg,#555 0 6px,transparent 6px 10px)', 'Linked', 'A phone or second laptop is connected.']] as [$c, $t, $d])
                <div class="state"><div class="swatch" style="background: {{ $c }}; border: 1px solid #333"></div><b>{{ $t }}</b><span>{{ $d }}</span></div>
            @endforeach
        </div>
    </div>
</section>

{{-- Numbers from this site --}}
<section style="padding-top: 20px">
    <div class="wrap">
        <div class="section-head">
            <span class="kicker">In numbers</span>
            <h2>Counted, not guessed</h2>
            <p class="dim">Read from this website's own records. When a number cannot be read, it shows a dash.</p>
        </div>
        <div class="numbers">
            <div><div class="v">{{ $n($stats['downloads']) }}</div><div class="k">Downloads</div></div>
            <div><div class="v">{{ $n($stats['computers']) }}</div><div class="k">Computers running</div></div>
            <div><div class="v">{{ $n($stats['churches']) }}</div><div class="k">Licensed churches</div></div>
            <div><div class="v">{{ $n($stats['visitors']) }}</div><div class="k">Visitors, 30 days</div></div>
        </div>
    </div>
</section>

{{-- SOLEDAYO X --}}
<section style="padding-top: 20px">
    <div class="wrap">
        <div class="card" style="display: flex; flex-wrap: wrap; gap: 32px; align-items: center; padding: 32px">
            <div style="flex: 0 1 280px; text-align: center; background: #000; border: 1px solid var(--line-2); border-radius: 14px; padding: 26px">
                <div class="mono dim">Sermon</div>
                <div style="font-size: 64px; font-weight: 700; letter-spacing: -.03em; line-height: 1.1; font-variant-numeric: tabular-nums">24:59</div>
                <div class="mono dim">Next: Altar call</div>
            </div>
            <div style="flex: 1 1 380px">
                <span class="kicker">Also from us</span>
                <h2 style="font-size: 30px">SOLEDAYO X, the service timer</h2>
                <p class="muted" style="margin: 0 0 18px; font-size: 16px">A countdown for the screen and the pulpit, run sheets for every service and a phone remote. Its own app, with its own free trial.</p>
                <a class="btn btn-line" href="{{ route('timer') }}">Discover SOLEDAYO X</a>
            </div>
        </div>
    </div>
</section>

{{-- Questions --}}
<section id="faq">
    <div class="wrap" style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 10px; max-width: 920px">
        <span class="kicker">Questions</span>
        <h2 style="margin-bottom: 22px">Answered plainly</h2>
        @include('site.partials.faq', ['faq' => [
            ['Does SoleXpro need the internet during the service?', 'No. Activating a licence needs the internet once. After that SoleXpro checks in when it can and keeps working offline for months, so a church without internet on Sunday is never stopped.'],
            ['Does verse detection send the sermon anywhere?', 'Not unless you choose to. Detection runs on the laptop by default. You can switch on an online transcription service for sharper results, using your own key.'],
            ['Can we bring our songs from another program?', 'Yes. Import an EasyWorship library, SongSelect lyrics files, OpenLyrics or ChordPro files, or paste plain text. PowerPoint, Keynote and PDF files come in as slides.'],
            ['Mac and Windows on one licence?', 'Yes. A licence counts computers, whichever system they run. Standard covers 2 computers and Pro covers 3.'],
            ['What happens when the trial ends?', 'Nothing is lost. You can still open and prepare everything, and the screens show a small mark until you activate a licence.'],
            ['We changed laptops. Do we pay again?', 'No. Remove the old computer in your account on this website, or deactivate it in SoleXpro, then activate the new one.'],
        ]])
    </div>
</section>

{{-- Downloads band --}}
<section style="padding-top: 0">
    <div class="wrap">
        <div class="cta">
            <div>
                <span class="kicker">Download</span>
                <h2 style="margin: 0">Ready for this Sunday</h2>
                <p class="muted" style="margin: 8px 0 0">Free for {{ config('xpro.trial_days') }} days on Mac and Windows. Buy when you are ready and activate the same app.</p>
            </div>
            <div class="row">
                <a class="btn btn-gold btn-lg" href="{{ route('downloads') }}">All downloads</a>
                <a class="btn btn-line btn-lg" href="{{ route('pricing') }}">See pricing</a>
            </div>
        </div>
    </div>
</section>
@endsection
