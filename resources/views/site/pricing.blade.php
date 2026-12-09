@extends('site.layout', ['title' => 'Pricing', 'description' => 'SoleXpro licences: pay once, with a year of updates.'])
@section('content')
<section class="hero center" style="padding-bottom: 20px">
    <div class="bg-grid"></div>
    <div class="wrap" style="position: relative">
        <span class="eyebrow reveal"><span class="dot"></span>Pay once · keep it</span>
        <h1 class="reveal" style="font-size: 60px; --d: .08s">Simple pricing for every church</h1>
        <p class="lead">Each licence is yours to keep and includes a year of new versions. Renew updates when you want them; SoleXpro keeps working either way.</p>
    </div>
</section>

<section style="padding-top: 20px">
    <div class="wrap">
        <div class="grid3">
            @foreach ($plans as $key => $p)
                @include('site.plan-card', ['key' => $key, 'p' => $p])
            @endforeach
        </div>
        <p class="dim" style="font-size: 14px; margin-top: 18px">Pay by card, bank transfer or USSD in naira through Paystack, or by international card in dollars. Your licence key arrives by email straight away and stays in your account.</p>
    </div>
</section>

<section id="download" style="padding-top: 10px">
    <div class="wrap center reveal" style="text-align: center">
        <span class="kicker">Try it first</span>
        <h2>Download the free trial</h2>
        <p class="lead" style="max-width: 640px; margin: 0 auto">Every feature for {{ config('xpro.trial_days') }} days. The trial starts the first time you open SoleXpro. @if ($version)Version {{ $version }}.@endif</p>
        @include('site.partials.os-buttons', ['product' => 'xpro'])
        <p class="dim" style="font-size: 14px; margin-top: 18px">Looking for the service timer? <a href="{{ route('timer') }}">SOLEDAYO X</a> is sold separately.</p>
    </div>
</section>

<section id="faq">
    <div class="wrap" style="max-width: 920px">
        <span class="kicker">Questions</span>
        <h2 style="margin-bottom: 22px">About buying</h2>
        @include('site.partials.faq', ['faq' => [
            ['What happens when the trial ends?', 'Nothing is lost. You can still open and prepare everything; the screens show a watermark until you activate a licence.'],
            ['Does it need the internet on Sunday?', 'No. Activation needs the internet once; after that SoleXpro checks in now and then when it can, and keeps working offline.'],
            ['We changed laptops. Do we pay again?', 'No. Remove the old computer in your account (or deactivate it in SoleXpro) and activate the new one.'],
            ['Mac and Windows on one licence?', 'Yes. A licence counts computers, whichever system they run.'],
            ['What does renewing updates give?', 'Another year of new versions from the day your updates end (or from today if they have already ended). Your licence keeps working without it.'],
            ['Do you have a discount code?', 'If you were given one, enter it on the checkout page before paying.'],
        ]])
    </div>
</section>
@endsection
