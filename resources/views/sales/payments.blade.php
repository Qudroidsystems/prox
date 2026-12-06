@extends('layouts.master', ['pagetitle' => 'Payments'])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero title="Payments" icon="ri-bank-card-line" subtitle="Every payment started on the website through Paystack." />
    @include('sales.tabs')
    <x-cb.card title="Payments" icon="ri-bank-card-line" :count="$orders->total()" :flush="true">
        @include('sales.orders-table', ['orders' => $orders])
    </x-cb.card>
    <div class="mt-3">{{ $orders->links() }}</div>
</div></div></div>
@endsection
