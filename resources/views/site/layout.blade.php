<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title . ' · ' : '' }}SoleXpro</title>
    <meta name="description" content="{{ $description ?? 'SoleXpro is church presentation software for Mac and Windows: songs, scripture that follows the sermon, media, stage display, LED walls and livestream, from one desk.' }}">
    <meta name="theme-color" content="#090D1A">
    <meta name="color-scheme" content="dark light">
    {{-- The saved theme (or the computer's) before the page paints, so it never flashes the wrong one. --}}
    <script>(function(){var t;try{t=localStorage.getItem('sx-theme')}catch(e){}if(!t){t=matchMedia('(prefers-color-scheme: light)').matches?'light':'dark'}document.documentElement.setAttribute('data-theme',t)})();</script>
    <meta property="og:title" content="{{ $title ?? 'SoleXpro' }}">
    <meta property="og:description" content="{{ $description ?? 'Church presentation software: songs, scripture and media on every screen.' }}">
    <meta property="og:type" content="website">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=5">
    <script src="{{ asset('js/site.js') }}?v=5" defer></script>
</head>
<body>
<div class="top-bar">
    <header class="top" id="top">
        <a class="brand" href="{{ route('home') }}" aria-label="SoleXpro home"><span class="mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M17 6.5C15.8 5.3 14.1 4.5 12 4.5c-3 0-5 1.6-5 3.8 0 4.9 10 2.6 10 7.6 0 2.2-2.1 3.6-5 3.6-2.3 0-4.1-.8-5.3-2.2"/></svg></span><span>Sole<b>Xpro</b></span></a>

        <nav class="nav">
            <a href="{{ route('home') }}#features">Features</a>
            <a href="{{ route('changelog') }}" @class(['on' => request()->routeIs('changelog')])>What's new</a>
            <a href="{{ route('downloads') }}" @class(['on' => request()->routeIs('downloads')])>Downloads</a>
            <a href="{{ route('library') }}" @class(['on' => request()->routeIs('library')])>Library</a>
            <a href="{{ route('pricing') }}" @class(['on' => request()->routeIs('pricing', 'buy')])>Pricing</a>
            <a href="{{ route('help') }}" @class(['on' => request()->routeIs('help*')])>Help</a>
            <a href="{{ route('timer') }}" @class(['on' => request()->routeIs('timer')])>SOLEDAYO X</a>
        </nav>
        <div class="right">
            <button class="icon-btn theme-toggle" type="button" data-theme-toggle aria-label="Switch theme">
                <svg class="moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/></svg>
                <svg class="sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
            </button>
            @auth('customer')
                <a href="{{ route('site.account') }}" class="btn btn-line btn-sm hide-sm">{{ \Illuminate\Support\Str::limit(auth('customer')->user()->church ?: auth('customer')->user()->name, 22) }}</a>
                <form method="post" action="{{ route('site.logout') }}" class="hide-sm">@csrf<button class="btn btn-line btn-sm">Sign out</button></form>
            @else
                <a href="{{ route('site.login') }}" class="btn btn-line btn-sm hide-sm">Sign in</a>
                <a class="btn btn-gold btn-sm hide-sm" href="{{ request()->routeIs('timer') ? route('timer') . '#download' : route('downloads') }}">Download</a>
            @endauth
            <button class="icon-btn menu-toggle" type="button" aria-label="Menu" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
        </div>
    </header>
</div>
<div class="wrap">
    @if (session('notice'))<div class="notice">{{ session('notice') }}</div>@endif
    @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
</div>
@yield('content')
<footer>
    <div class="foot">
        <div>
            <a class="brand" href="{{ route('home') }}" style="margin-bottom: 14px"><span class="mark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M17 6.5C15.8 5.3 14.1 4.5 12 4.5c-3 0-5 1.6-5 3.8 0 4.9 10 2.6 10 7.6 0 2.2-2.1 3.6-5 3.6-2.3 0-4.1-.8-5.3-2.2"/></svg></span><span>Sole<b>Xpro</b></span></a>
            <p class="dim" style="font-size: 14px; max-width: 320px; margin: 0">Church presentation software for Mac and Windows. Songs, scripture and media on every screen, from one desk.</p>
        </div>
        <div>
            <h4>Product</h4>
            <a href="{{ route('home') }}#features">Features</a>
            <a href="{{ route('changelog') }}">What's new</a>
            <a href="{{ route('downloads') }}">Downloads</a>
            <a href="{{ route('library') }}">Library</a>
            <a href="{{ route('pricing') }}">Pricing</a>
            <a href="{{ route('timer') }}">SOLEDAYO X timer</a>
        </div>
        <div>
            <h4>Help</h4>
            <a href="{{ route('help') }}">Guides and tutorials</a>
            <a href="{{ route('pricing') }}#faq">Questions</a>
            <a href="{{ route('contact') }}">Contact us</a>
            @if (config('xpro.brand.whatsapp'))<a href="{{ config('xpro.brand.whatsapp') }}" rel="noopener" target="_blank">WhatsApp community</a>@endif
            @if (config('xpro.brand.youtube'))<a href="{{ config('xpro.brand.youtube') }}" rel="noopener" target="_blank">YouTube</a>@endif
        </div>
        <div>
            <h4>Account</h4>
            @auth('customer')
                <a href="{{ route('site.account') }}">My licences</a>
            @else
                <a href="{{ route('site.login') }}">Sign in</a>
                <a href="{{ route('site.register') }}">Create an account</a>
            @endauth
            <a href="{{ route('console') }}">Church console</a>
        </div>
    </div>
    <div class="credits">
        <span>Developed by <b>{{ config('xpro.brand.developer') }}</b> · Owned by <b>{{ config('xpro.brand.owner') }}</b></span>
        <span>© {{ date('Y') }} SoleXpro</span>
    </div>
</footer>
</body>
</html>
