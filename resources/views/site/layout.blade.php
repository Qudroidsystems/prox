<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title . ' · ' : '' }}SOLEDAYO Xpro</title>
    <meta name="description" content="SOLEDAYO Xpro church presentation software and the SOLEDAYO X service timer, for Mac and Windows.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body>
<header class="top">
    <a class="brand" href="{{ route('home') }}"><span class="w">SOLEDAYO</span><span class="x">X</span><span class="p">PRO</span></a>
    <nav class="nav">
        <a href="{{ route('home') }}#features">Features</a>
        <a href="{{ route('pricing') }}" @class(['on' => request()->routeIs('pricing')])>Pricing</a>
        <a href="{{ route('timer') }}" @class(['on' => request()->routeIs('timer')])>SOLEDAYO X timer</a>
        <a href="{{ route('pricing') }}#download">Download</a>
    </nav>
    <div class="right">
        @auth('customer')
            <a href="{{ route('site.account') }}" style="color: var(--text); text-decoration: none">{{ auth('customer')->user()->church ?: auth('customer')->user()->name }}</a>
            <form method="post" action="{{ route('site.logout') }}">@csrf<button class="btn btn-line btn-sm">Sign out</button></form>
        @else
            <a href="{{ route('site.login') }}" style="color: var(--text); text-decoration: none">Sign in</a>
            <a class="btn btn-gold" href="{{ request()->routeIs('timer') ? route('timer') : route('pricing') }}#download">Try free for {{ config('xpro.trial_days') }} days</a>
        @endauth
    </div>
</header>
<div class="wrap">
    @if (session('notice'))<div class="notice">{{ session('notice') }}</div>@endif
    @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
</div>
@yield('content')
<footer>
    <div class="wrap">
        <div style="flex: 1 1 320px">SOLEDAYO Xpro and SOLEDAYO X · by Qudroid Systems for THE EXPRESSION CHURCH</div>
        <a href="{{ route('pricing') }}#faq">Questions</a>
        <a href="{{ route('console') }}">Church console</a>
        @if (config('xpro.support_email'))<a href="mailto:{{ config('xpro.support_email') }}">Contact support</a>@endif
    </div>
</footer>
</body>
</html>
