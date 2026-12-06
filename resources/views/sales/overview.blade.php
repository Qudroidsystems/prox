@extends('layouts.master', ['pagetitle' => 'Xpro Sales'])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero title="SOLEDAYO Xpro sales" icon="ri-shopping-bag-3-line" subtitle="Licences sold on the website, payments, free trials and the versions people download." />
    @include('sales.tabs')

    @unless (\App\Support\Signer::enabled())
        <div class="alert alert-danger">Licences cannot be signed yet: run <code>php artisan xpro:keys --write</code> on the server, then build the public key into Xpro.</div>
    @endunless
    @unless (\App\Support\Paystack::enabled())
        <div class="alert alert-warning">Payments are off: add PAYSTACK_SECRET_KEY and PAYSTACK_PUBLIC_KEY to .env.</div>
    @endunless

    <div class="row g-3 mb-3">
        @foreach ($stats as $label => $value)
            <div class="col-6 col-lg-4 col-xxl-2"><x-cb.stat :label="$label" :value="$value" icon="ri-bar-chart-2-line" /></div>
        @endforeach
    </div>

    <x-cb.card title="Latest payments" icon="ri-bank-card-line" :flush="true">
        @include('sales.orders-table', ['orders' => $orders])
    </x-cb.card>
</div></div></div>
@endsection
