@extends('site.layout', ['title' => "What's new", 'description' => 'Release notes for every version of SoleXpro and SOLEDAYO X.'])
@section('content')
<section class="page-head" style="padding-bottom: 12px">
    <div class="bg-grid"></div>
    <div class="wrap reveal" style="position: relative">
        <span class="kicker">Release notes</span>
        <h1>What's new in {{ config("xpro.products.$product.name") }}</h1>
        <div class="row" style="gap: 8px; margin-top: 18px">
            @foreach (config('xpro.products') as $k => $p)
                <a @class(['btn btn-sm', 'btn-gold' => $k === $product, 'btn-line' => $k !== $product]) href="{{ route('changelog', $k === 'xpro' ? [] : ['app' => $k]) }}">{{ $p['name'] }}</a>
            @endforeach
        </div>
    </div>
</section>
<section style="padding-top: 20px">
    <div class="wrap">
        @forelse ($entries as $e)
            <div class="log reveal" id="v{{ $e->version }}">
                <div>
                    <div class="v">v{{ $e->version }} @if ($e->channel === 'beta')<span class="pill">BETA</span>@endif</div>
                    <div class="dim" style="font-size: 14px; margin-top: 4px">{{ $e->date?->format('j F Y') }}</div>
                    <div class="dim mono" style="margin-top: 8px; font-size: 10.5px">{{ $e->platforms->map(fn ($p) => \App\Models\Release::PLATFORMS[$p] ?? $p)->implode(' · ') }}</div>
                </div>
                <div>
                    <h3 style="margin: 0; font-size: 20px">{{ $e->title ?: 'SoleXpro ' . $e->version }}</h3>
                    @if ($lines = \App\Models\Release::noteLines($e->notes))
                        <ul>@foreach ($lines as $l)<li>{{ $l }}</li>@endforeach</ul>
                    @else
                        <p class="muted">Fixes and improvements.</p>
                    @endif
                </div>
            </div>
        @empty
            <div class="card"><p class="muted" style="margin: 0">The first version is on its way. <a href="{{ route('contact') }}">Ask us to tell you</a> when it is out.</p></div>
        @endforelse
    </div>
</section>
@endsection
