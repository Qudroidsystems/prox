@extends('layouts.master', ['pagetitle' => 'Trials'])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero title="Free trials" icon="ri-time-line" subtitle="Computers that started the {{ config('xpro.trial_days') }}-day trial (one per computer)." />
    @include('sales.tabs')
    <x-cb.card title="Trials" icon="ri-time-line" :count="$trials->total()" :flush="true">
        @if ($trials->isEmpty())
            <div class="empty-state"><i class="ri-time-line"></i><h6>No trials yet</h6><p>A trial starts the first time someone opens the app.</p></div>
        @else
        <table class="cb-table stack">
            <thead><tr><th>App</th><th>Started</th><th>Ends</th><th>System</th><th>Version</th><th>Last seen</th></tr></thead>
            <tbody>
            @foreach ($trials as $t)
                <tr class="{{ $t->expires_at->isPast() ? 'opacity-50' : '' }}">
                    <td data-label="App">{{ \App\Support\Licensing::productName($t->product) }}</td>
                    <td data-label="Started">{{ $t->started_at->format('j M Y') }}</td>
                    <td data-label="Ends">{{ $t->expires_at->format('j M Y') }}{{ $t->expires_at->isPast() ? ' (ended)' : '' }}</td>
                    <td data-label="System">{{ $t->platform === 'macos' ? 'Mac' : ucfirst((string) $t->platform) }}</td>
                    <td data-label="Version">{{ $t->app_version }}</td>
                    <td data-label="Last seen">{{ $t->last_seen_at?->diffForHumans() }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </x-cb.card>
    <div class="mt-3">{{ $trials->links() }}</div>
</div></div></div>
@endsection
