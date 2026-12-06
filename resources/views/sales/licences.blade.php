@extends('layouts.master', ['pagetitle' => 'Licences'])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero title="Licences" icon="ri-key-2-line" subtitle="Every licence key for SOLEDAYO Xpro and the SOLEDAYO X timer: who has it and how many computers use it." />
    @include('sales.tabs')

    <x-cb.card title="Make a licence without payment" icon="ri-gift-line">
        <p class="text-muted small">For a partner church, a replacement or a gift. The person needs a customer account on the website; the key is emailed to them.</p>
        <form method="POST" action="{{ route('sales.licences.issue') }}" class="row g-2 align-items-end">@csrf
            <div class="col-md-4"><label class="form-label">Their email</label><input name="email" type="email" class="form-control" required></div>
            <div class="col-md-2"><label class="form-label">Plan</label><select name="plan" class="form-select">@foreach ($plans as $k => $p)<option value="{{ $k }}">{{ \App\Support\Licensing::productName($p['product'] ?? 'xpro') }}{{ $p['name'] !== \App\Support\Licensing::productName($p['product'] ?? 'xpro') ? ' ' . $p['name'] : '' }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Note <span class="small text-muted">(only you see it)</span></label><input name="note" class="form-control" maxlength="190"></div>
            <div class="col-md-2"><button class="btn btn-primary w-100">Make licence</button></div>
        </form>
    </x-cb.card>

    <x-cb.card title="Licences" icon="ri-key-2-line" :count="$licenses->total()" :flush="true" class="mt-3">
        <x-slot:tools>
            <form method="GET" class="d-flex gap-2"><input name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Key, email or church"><button class="btn btn-sm btn-light">Search</button></form>
        </x-slot:tools>
        @if ($licenses->isEmpty())
            <div class="empty-state"><i class="ri-key-line"></i><h6>No licences{{ $q ? ' match' : ' yet' }}</h6></div>
        @else
        <table class="cb-table stack">
            <thead><tr><th>Key</th><th>Customer</th><th>App</th><th>Plan</th><th>Computers</th><th>Updates until</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach ($licenses as $l)
                <tr>
                    <td data-label="Key"><code>{{ $l->key }}</code>@if ($l->note)<div class="small text-muted">{{ $l->note }}</div>@endif</td>
                    <td data-label="Customer"><span class="subject-name">{{ $l->customer->licensee() }}</span><div class="small text-muted">{{ $l->customer->email }}</div></td>
                    <td data-label="App">{{ $l->productName() }}</td>
                    <td data-label="Plan">{{ $l->planName() }}</td>
                    <td data-label="Computers">{{ $l->in_use }} / {{ $l->seats }}</td>
                    <td data-label="Updates until">{{ $l->updates_until?->format('j M Y') }}</td>
                    <td data-label="Status"><span class="status-pill {{ $l->status === 'active' ? 'st-success' : 'st-danger' }}">{{ $l->status }}</span></td>
                    <td class="text-end text-nowrap">
                        <form method="POST" action="{{ route('sales.licences.status', $l) }}" class="d-inline">@csrf
                            @if ($l->status === 'active')
                                <input type="hidden" name="status" value="revoked"><button class="action-btn btn-danger-soft" onclick="return confirm('Stop this licence? Its computers go back to trial mode when they check in.')"><i class="ri-forbid-line"></i>Revoke</button>
                            @else
                                <input type="hidden" name="status" value="active"><button class="action-btn btn-open"><i class="ri-restart-line"></i>Restore</button>
                            @endif
                        </form>
                        <form method="POST" action="{{ route('sales.licences.reset', $l) }}" class="d-inline" onsubmit="return confirm('Remove all computers of this licence?')">@csrf
                            <button class="action-btn btn-open"><i class="ri-computer-line"></i>Free computers</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </x-cb.card>
    <div class="mt-3">{{ $licenses->links() }}</div>
</div></div></div>
@endsection
