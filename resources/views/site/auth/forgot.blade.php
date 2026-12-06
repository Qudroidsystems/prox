@extends('site.layout', ['title' => 'Forgot password'])
@section('content')
<section class="wrap auth">
    <div class="card">
        <h1 style="font-size: 30px">Forgot your password?</h1>
        <form method="post" action="{{ route('password.email') }}">
            @csrf
            <div class="field"><label for="email">Your account's email</label><input id="email" name="email" type="email" required autofocus></div>
            <button class="btn btn-gold" style="width: 100%">Email me a link</button>
        </form>
    </div>
</section>
@endsection
