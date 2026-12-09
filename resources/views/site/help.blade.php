@extends('site.layout', ['title' => 'Help and tutorials', 'description' => 'Guides and video tutorials for SoleXpro and SOLEDAYO X.'])
@section('content')
<section class="page-head" style="padding-bottom: 20px">
    <div class="bg-grid"></div>
    <div class="wrap reveal" style="position: relative">
        <span class="kicker">Help centre</span>
        <h1>Guides and tutorials</h1>
        <p class="lead" style="max-width: 640px">Step-by-step help for setting up the desk, bringing in songs, going live and training new volunteers.</p>
        <form class="search" method="get" action="{{ route('help') }}" style="margin-top: 22px">
            <input type="search" name="q" value="{{ $q }}" placeholder="Search the guides: stage display, import songs, licence…" aria-label="Search the guides">
            <button class="btn btn-gold">Search</button>
        </form>
    </div>
</section>
<section style="padding-top: 10px">
    <div class="wrap">
        @if ($q !== '')<p class="muted">{{ $count }} {{ \Illuminate\Support\Str::plural('guide', $count) }} for “{{ $q }}”. <a href="{{ route('help') }}">Show all</a></p>@endif
        @forelse ($groups as $category => $guides)
            <h3 class="mono dim" style="margin: 30px 0 14px; font-size: 12px">{{ $category }}</h3>
            <div class="grid3">
                @foreach ($guides as $g)
                    <a class="guide-link reveal" href="{{ route('help.guide', $g) }}">
                        <b>{{ $g->title }}</b>@if ($g->video_url) <span class="pill" style="margin-left: 6px">VIDEO</span>@endif
                        @if ($g->summary)<p>{{ $g->summary }}</p>@endif
                    </a>
                @endforeach
            </div>
        @empty
            <div class="card"><p class="muted" style="margin: 0">{{ $q !== '' ? 'No guide matches that yet.' : 'Guides are on their way.' }} <a href="{{ route('contact') }}">Ask us directly</a> and we will help.</p></div>
        @endforelse

        <div class="cta" style="margin-top: 48px">
            <div><h2 style="font-size: 28px; margin: 0">Still stuck?</h2><p class="muted" style="margin: 8px 0 0">Tell us what you are trying to do. We answer by email, usually within a day.</p></div>
            <a class="btn btn-gold btn-lg" href="{{ route('contact') }}">Contact support</a>
        </div>
    </div>
</section>
@endsection
