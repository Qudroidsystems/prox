@if ($orders->isEmpty())
    <div class="empty-state"><i class="ri-bank-card-line"></i><h6>No payments yet</h6><p>Payments made on the website appear here.</p></div>
@else
<table class="cb-table stack">
    <thead><tr><th>When</th><th>Customer</th><th>Plan</th><th>Amount</th><th>Licence</th><th>Reference</th><th>Status</th></tr></thead>
    <tbody>
    @foreach ($orders as $o)
        <tr>
            <td data-label="When">{{ $o->created_at->format('j M Y H:i') }}</td>
            <td data-label="Customer"><span class="subject-name">{{ $o->customer->licensee() }}</span><div class="small text-muted">{{ $o->customer->email }}</div></td>
            <td data-label="Plan">{{ \App\Support\Licensing::productName(\App\Support\Licensing::productOf($o->plan)) }}@if (config("xpro.plans.{$o->plan}.name") !== \App\Support\Licensing::productName(\App\Support\Licensing::productOf($o->plan))) · {{ config("xpro.plans.{$o->plan}.name", $o->plan) }}@endif</td>
            <td data-label="Amount">{{ $o->price() }}</td>
            <td data-label="Licence"><code>{{ $o->license?->key }}</code></td>
            <td data-label="Reference" class="small text-muted">{{ $o->reference }}</td>
            <td data-label="Status"><span class="status-pill {{ ['paid' => 'st-success', 'pending' => 'st-warning'][$o->status] ?? 'st-danger' }}">{{ $o->status }}</span></td>
        </tr>
    @endforeach
    </tbody>
</table>
@endif
