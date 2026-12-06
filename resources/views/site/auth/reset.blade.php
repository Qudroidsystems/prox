@extends('site.layout', ['title' => 'New password'])
@section('content')
<section class="wrap auth">
    <div class="card">
        <h1 style="font-size: 30px">Choose a new password</h1>
        <form method="post" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ $email }}" required></div>
            <div class="field"><label for="password">New password</label><input id="password" name="password" type="password" required></div>
            <div class="field"><label for="password_confirmation">New password again</label><input id="password_confirmation" name="password_confirmation" type="password" required></div>
            <button class="btn btn-gold" style="width: 100%">Save password</button>
        </form>
    </div>
</section>
@endsection
