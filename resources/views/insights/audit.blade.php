@extends('layouts.master', ['pagetitle' => 'Audit log'])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero title="Audit log" icon="ri-file-list-3-line" subtitle="What staff changed in the console: licences, versions, discount codes, the library, guides and messages." />
    <form class="mb-3 d-flex gap-2" method="get"><input name="q" value="{{ $q }}" class="form-control" style="max-width: 320px" placeholder="licence, release, coupon…"><button class="btn btn-light">Search</button></form>
    <x-cb.card title="Changes" icon="ri-history-line" :count="$logs->total()" :flush="true">
        @if ($logs->isEmpty())
            <div class="empty-state"><i class="ri-file-list-3-line"></i><h6>Nothing logged yet</h6></div>
        @else
        <table class="cb-table stack"><thead><tr><th>When</th><th>Who</th><th>What</th><th>Details</th></tr></thead><tbody>
            @foreach ($logs as $l)
                <tr>
                    <td data-label="When" class="small text-nowrap">{{ $l->created_at?->format('j M Y, H:i') }}</td>
                    <td data-label="Who">{{ $l->user?->name ?? 'System' }}</td>
                    <td data-label="What"><span class="font-monospace small">{{ $l->action }}</span>@if ($l->subject_type)<div class="small text-muted">{{ $l->subject_type }} #{{ $l->subject_id }}</div>@endif</td>
                    <td data-label="Details" class="small text-muted">{{ collect($l->details ?? [])->map(fn ($v, $k) => "$k: " . (is_scalar($v) ? $v : json_encode($v)))->implode(' · ') }}</td>
                </tr>
            @endforeach
        </tbody></table>
        <div class="p-3">{{ $logs->links() }}</div>
        @endif
    </x-cb.card>
</div></div></div>
@endsection
