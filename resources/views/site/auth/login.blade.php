@extends('site.layout', ['title' => 'Sign in'])
@section('content')
<section class="wrap auth">
    <div class="card">
        <h1 style="font-size: 30px">Sign in</h1>
        <form method="post" action="{{ route('site.login') }}">
            @csrf
            <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus></div>
            <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required></div>
            <label style="display: flex; gap: 8px; align-items: center; margin-bottom: 14px"><input type="checkbox" name="remember" style="min-height: 0"> Keep me signed in</label>
            <button class="btn btn-gold" style="width: 100%">Sign in</button>
        </form>
        <p class="muted" style="font-size: 14px">No account? <a href="{{ route('site.register') }}">Create one</a> · <a href="{{ route('password.request') }}">Forgot your password?</a></p>
    </div>
</section>
@endsection
