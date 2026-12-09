@extends('site.layout', ['title' => 'Buy ' . $plan['name']])
@section('content')
@php
    $ngn = $coupon ? $coupon->apply($plan['ngn']) : $plan['ngn'];
    $usd = $coupon ? $coupon->apply($plan['usd']) : $plan['usd'];
@endphp
<section class="wrap auth" style="max-width: 560px">
    <div class="card" style="padding: 30px">
        <span class="kicker">Checkout</span>
        <h1 style="font-size: 30px">{{ empty($plan['renewal']) ? 'Buy ' . ($plan['name'] === $product ? $product : "$product {$plan['name']}") : "Renew $product updates" }}</h1>
        <ul class="muted" style="line-height: 1.9; padding-left: 18px">@foreach ($plan['features'] as $f)<li>{{ $f }}</li>@endforeach</ul>
        @unless ($ready)
            <div class="error">Payments are not open yet. Please check back soon or contact us.</div>
        @endunless

        <form method="get" action="{{ route('buy', $key) }}" class="field" style="flex-direction: row; gap: 8px; align-items: flex-end">
            <div style="flex: 1; display: flex; flex-direction: column; gap: 6px"><label for="code">Discount code <span class="dim">(optional)</span></label><input id="code" name="coupon" value="{{ request('coupon') }}" maxlength="40" style="text-transform: uppercase"></div>
            <button class="btn btn-line">Apply</button>
        </form>
        @if ($coupon)
            <div class="notice">Code <b class="key">{{ $coupon->code }}</b> takes {{ $coupon->percent_off }}% off.</div>
        @elseif ($couponTried)
            <div class="error">That code is not valid for this purchase, or it has ended.</div>
        @endif

        <form method="post" action="{{ route('buy', $key) }}">
            @csrf
            @if ($coupon)<input type="hidden" name="coupon" value="{{ $coupon->code }}">@endif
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
                <label style="display: flex; gap: 10px; align-items: center; color: var(--text); font-size: 15px"><input type="radio" name="currency" value="NGN" checked style="min-height: 0"> Naira · @if ($coupon)<s class="dim">₦{{ number_format($plan['ngn']) }}</s> @endif₦{{ number_format($ngn) }} (card, bank transfer, USSD)</label>
                @if ($plan['usd'] > 0)
                    <label style="display: flex; gap: 10px; align-items: center; color: var(--text); font-size: 15px"><input type="radio" name="currency" value="USD" style="min-height: 0"> US dollars · @if ($coupon)<s class="dim">${{ number_format($plan['usd']) }}</s> @endif${{ number_format($usd) }} (international card)</label>
                @endif
            </div>
            <button class="btn btn-gold" style="width: 100%" @disabled(! $ready && ! ($coupon && $coupon->percent_off === 100))>{{ $coupon && $coupon->percent_off === 100 ? 'Get my licence' : 'Pay with Paystack' }}</button>
            <p class="dim" style="font-size: 13px">You go to Paystack's secure page to pay, then come back here. Your licence key appears in your account and in your email.</p>
        </form>
    </div>
</section>
@endsection
