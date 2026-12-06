@extends('site.layout', ['title' => 'Buy ' . $plan['name']])
@section('content')
<section class="wrap auth" style="max-width: 560px">
    <div class="card">
        <h1 style="font-size: 30px">{{ empty($plan['renewal']) ? 'Buy ' . ($plan['name'] === $product ? $product : "$product {$plan['name']}") : "Renew $product updates" }}</h1>
        <ul class="muted" style="line-height: 1.9">@foreach ($plan['features'] as $f)<li>{{ $f }}</li>@endforeach</ul>
        @unless ($ready)
            <div class="error">Payments are not open yet. Please check back soon or contact us.</div>
        @endunless
        <form method="post" action="{{ route('buy', $key) }}">
            @csrf
            @if (! empty($plan['renewal']))
                <div class="field">
                    <label for="license_id">Licence to renew</label>
                    <select id="license_id" name="license_id" required>
                        @forelse ($licenses as $l)
                            <option value="{{ $l->id }}">{{ $l->key }} · {{ $l->planName() }} · updates until {{ $l->updates_until?->format('j M Y') }}</option>
                        @empty
                            <option value="">You have no licence yet</option>
                        @endforelse
                    </select>
                </div>
            @endif
            <div class="field">
                <label>Pay in</label>
                <label style="display: flex; gap: 10px; align-items: center; color: var(--text); font-size: 15px"><input type="radio" name="currency" value="NGN" checked style="min-height: 0"> Naira · ₦{{ number_format($plan['ngn']) }} (card, bank transfer, USSD)</label>
                @if ($plan['usd'] > 0)
                    <label style="display: flex; gap: 10px; align-items: center; color: var(--text); font-size: 15px"><input type="radio" name="currency" value="USD" style="min-height: 0"> US dollars · ${{ number_format($plan['usd']) }} (international card)</label>
                @endif
            </div>
            <button class="btn btn-gold" style="width: 100%" @disabled(! $ready)>Pay with Paystack</button>
            <p class="dim" style="font-size: 13px">You go to Paystack's secure page to pay, then come back here. Your licence key appears in your account and in your email.</p>
        </form>
    </div>
</section>
@endsection
