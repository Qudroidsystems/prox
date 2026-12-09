@extends('layouts.master', ['pagetitle' => 'Discount codes'])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero title="Discount codes" icon="ri-coupon-3-line" subtitle="Codes customers type at checkout. 100% off gives the licence without payment (for a partner church or a giveaway)." />
    @include('sales.tabs')
    <x-cb.card title="New code" icon="ri-add-line">
        <form method="POST" action="{{ route('sales.coupons.add') }}" class="row g-2">@csrf
            <div class="col-md-3"><label class="form-label">Code</label><input name="code" class="form-control text-uppercase font-monospace" required maxlength="40" placeholder="EASTER25" value="{{ old('code') }}"></div>
            <div class="col-md-2"><label class="form-label">% off</label><input name="percent_off" type="number" min="1" max="100" class="form-control" required value="{{ old('percent_off', 10) }}"></div>
            <div class="col-md-2"><label class="form-label">Times it can be used</label><input name="max_uses" type="number" min="1" class="form-control" placeholder="No limit" value="{{ old('max_uses') }}"></div>
            <div class="col-md-2"><label class="form-label">Ends on</label><input name="expires_on" type="date" class="form-control" value="{{ old('expires_on') }}"></div>
            <div class="col-md-3"><label class="form-label">Note</label><input name="note" class="form-control" maxlength="190" value="{{ old('note') }}"></div>
            <div class="col-12"><label class="form-label">Only for <span class="small text-muted">(none ticked: every plan)</span></label><div class="d-flex flex-wrap gap-3">
                @foreach (config('xpro.plans') as $k => $p)
                    <label class="form-check"><input class="form-check-input" type="checkbox" name="plans[]" value="{{ $k }}"> {{ \App\Support\Licensing::productName($p['product'] ?? 'xpro') }} · {{ $p['name'] }}</label>
                @endforeach
            </div></div>
            <div class="col-12"><button class="btn btn-primary">Make the code</button></div>
        </form>
    </x-cb.card>
    <x-cb.card title="Codes" icon="ri-coupon-line" :count="$coupons->count()" :flush="true" class="mt-3">
        @if ($coupons->isEmpty())
            <div class="empty-state"><i class="ri-coupon-3-line"></i><h6>No codes yet</h6></div>
        @else
        <table class="cb-table stack">
            <thead><tr><th>Code</th><th>Off</th><th>For</th><th>Used</th><th>Ends</th><th></th></tr></thead>
            <tbody>
            @foreach ($coupons as $c)
                <tr class="{{ $c->active ? '' : 'opacity-50' }}">
                    <td data-label="Code"><span class="font-monospace subject-name">{{ $c->code }}</span>@if ($c->note)<div class="small text-muted">{{ $c->note }}</div>@endif</td>
                    <td data-label="Off">{{ $c->percent_off }}%</td>
                    <td data-label="For" class="small">{{ empty($c->plans) ? 'Every plan' : collect($c->plans)->map(fn ($p) => config("xpro.plans.$p.name"))->implode(', ') }}</td>
                    <td data-label="Used">{{ $c->used }}{{ $c->max_uses ? ' of ' . $c->max_uses : '' }}</td>
                    <td data-label="Ends">{{ $c->expires_on?->format('j M Y') ?? '—' }}</td>
                    <td class="text-end"><form method="POST" action="{{ route('sales.coupons.toggle', $c) }}">@csrf<button class="action-btn btn-open">{{ $c->active ? 'Switch off' : 'Switch on' }}</button></form></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </x-cb.card>
</div></div></div>
@endsection
