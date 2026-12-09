@extends('site.layout', ['title' => $guide->title, 'description' => $guide->summary])
@section('content')
<section>
    <div class="wrap split aside">
        <article>
            <a href="{{ route('help') }}" class="mono dim" style="text-decoration: none">← Help · {{ $guide->category }}</a>
            <h1 style="margin-top: 18px">{{ $guide->title }}</h1>
            @if ($guide->summary)<p class="lead">{{ $guide->summary }}</p>@endif
            @if ($embed = $guide->embedUrl())
                <iframe class="video" src="{{ $embed }}" title="{{ $guide->title }}" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen loading="lazy"></iframe>
            @elseif ($guide->video_url)
                <p><a class="btn btn-line" href="{{ $guide->video_url }}" rel="noopener" target="_blank">Watch the video</a></p>
            @endif
            <div class="prose">{!! $guide->html() !!}</div>
            <p class="dim" style="margin-top: 40px; font-size: 14px">Updated {{ $guide->updated_at->format('j F Y') }} · Was this not enough? <a href="{{ route('contact') }}">Ask us</a>.</p>
        </article>
        <aside>
            @if ($related->isNotEmpty())
                <div class="mono dim" style="margin-bottom: 12px">More in {{ $guide->category }}</div>
                @foreach ($related as $g)
                    <a href="{{ route('help.guide', $g) }}" style="display: block; padding: 10px 0; border-top: 1px solid var(--line); color: var(--muted); text-decoration: none">{{ $g->title }}</a>
                @endforeach
            @endif
        </aside>
    </div>
</section>
@endsection
