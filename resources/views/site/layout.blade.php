<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title . ' · ' : '' }}SoleXpro</title>
    <meta name="description" content="{{ $description ?? 'SoleXpro is church presentation software for Mac and Windows: songs, scripture that follows the sermon, media, stage display, LED walls and livestream, from one desk.' }}">
    <meta name="theme-color" content="#0A0A0A">
    <meta name="color-scheme" content="dark">
    <meta property="og:title" content="{{ $title ?? 'SoleXpro' }}">
    <meta property="og:description" content="{{ $description ?? 'Church presentation software: songs, scripture and media on every screen.' }}">
    <meta property="og:type" content="website">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=3">
</head>
<body>
<div class="top-bar">
    <header class="top" id="top">
        <a class="brand" href="{{ route('home') }}" aria-label="SoleXpro home"><span class="mark">S</span><span>Sole<b>Xpro</b></span></a>
        <button class="menu-toggle" type="button" aria-label="Menu" onclick="document.getElementById('top').classList.toggle('open')">☰</button>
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
            @auth('customer')
                <a href="{{ route('site.account') }}" class="btn btn-line btn-sm">{{ \Illuminate\Support\Str::limit(auth('customer')->user()->church ?: auth('customer')->user()->name, 22) }}</a>
                <form method="post" action="{{ route('site.logout') }}">@csrf<button class="btn btn-line btn-sm">Sign out</button></form>
            @else
                <a href="{{ route('site.login') }}" class="btn btn-line btn-sm">Sign in</a>
                <a class="btn btn-gold btn-sm" href="{{ request()->routeIs('timer') ? route('timer') . '#download' : route('downloads') }}">Download</a>
            @endauth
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
            <a class="brand" href="{{ route('home') }}" style="margin-bottom: 14px"><span class="mark">S</span><span>Sole<b>Xpro</b></span></a>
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
