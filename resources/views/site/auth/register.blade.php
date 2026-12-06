@extends('site.layout', ['title' => 'Create an account'])
@section('content')
<section class="wrap auth">
    <div class="card">
        <h1 style="font-size: 30px">Create your account</h1>
        <p class="muted" style="font-size: 14px">Your licences, computers and downloads live here.</p>
        <form method="post" action="{{ route('site.register') }}">
            @csrf
            <div class="field"><label for="name">Your name</label><input id="name" name="name" value="{{ old('name') }}" required></div>
            <div class="field"><label for="church">Church or ministry</label><input id="church" name="church" value="{{ old('church') }}" placeholder="Shown on your licence"></div>
            <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required></div>
            <div class="field"><label for="country">Country</label><input id="country" name="country" value="{{ old('country') }}"></div>
            <div class="field"><label for="phone">Phone (optional)</label><input id="phone" name="phone" value="{{ old('phone') }}"></div>
            <div class="field"><label for="password">Password (at least 8 characters)</label><input id="password" name="password" type="password" required></div>
            <div class="field"><label for="password_confirmation">Password again</label><input id="password_confirmation" name="password_confirmation" type="password" required></div>
            <button class="btn btn-gold" style="width: 100%">Create account</button>
        </form>
        <p class="muted" style="font-size: 14px">Have an account? <a href="{{ route('site.login') }}">Sign in</a></p>
    </div>
</section>
@endsection
