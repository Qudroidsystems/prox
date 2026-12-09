@extends('site.layout', ['title' => 'Library', 'description' => 'Song packs, Bible translations, themes and backgrounds for SoleXpro.'])
@section('content')
<section class="page-head" style="padding-bottom: 20px">
    <div class="bg-grid"></div>
    <div class="wrap reveal" style="position: relative">
        <span class="kicker">Library</span>
        <h1>Songs, Bibles and looks, ready to use</h1>
        <p class="lead" style="max-width: 680px">Everything here can also be downloaded from inside SoleXpro (Library › Online). Items marked “Licensed” come with an active licence.</p>
        <div class="row" style="gap: 8px; margin-top: 18px">
            <a @class(['btn btn-sm', 'btn-gold' => ! $kind, 'btn-line' => $kind]) href="{{ route('library') }}">All</a>
            @foreach (\App\Models\LibraryItem::KINDS as $k => $n)
                @if ($counts[$k] ?? 0)<a @class(['btn btn-sm', 'btn-gold' => $kind === $k, 'btn-line' => $kind !== $k]) href="{{ route('library', ['kind' => $k]) }}">{{ $n }} <span class="dim">{{ $counts[$k] }}</span></a>@endif
            @endforeach
        </div>
    </div>
</section>
<section style="padding-top: 10px">
    <div class="wrap">
        <div class="grid3">
            @forelse ($items as $i)
                <div class="card reveal" style="display: flex; flex-direction: column; gap: 10px">
                    <div style="display: flex; justify-content: space-between; gap: 10px"><span class="mono dim">{{ $i->kindName() }}</span><span @class(['pill', 'pill-green' => $i->isFree()])>{{ $i->isFree() ? 'FREE' : 'LICENSED' }}</span></div>
                    <h3 style="margin: 0; font-size: 18px">{{ $i->title }}</h3>
                    @if ($i->description)<p class="muted" style="margin: 0; font-size: 14px">{{ $i->description }}</p>@endif
                    <div class="dim" style="font-size: 13px">{{ collect([$i->language, $i->item_count ? number_format($i->item_count) . ' inside' : null, $i->sizeLabel(), 'v' . $i->version])->filter()->implode(' · ') }}</div>
                    <div style="margin-top: auto; padding-top: 6px">
                        @if ($i->isFree())
                            <a class="btn btn-line btn-sm" href="{{ route('library.download', $i->slug) }}" rel="nofollow">Download</a>
                        @else
                            <span class="dim" style="font-size: 13px">Download it inside SoleXpro</span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="card" style="grid-column: 1 / -1"><p class="muted" style="margin: 0">The library is being filled. Come back soon, or <a href="{{ route('contact', ['topic' => 'feature']) }}">tell us</a> what you would like in it.</p></div>
            @endforelse
        </div>
    </div>
</section>
@endsection
