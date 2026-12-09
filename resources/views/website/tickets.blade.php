@extends('layouts.master', ['pagetitle' => 'Messages'])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero title="Messages" icon="ri-customer-service-2-line" subtitle="What people sent from the website's contact page. Answer here: the answer goes to them by email." />
    @include('layouts.inc.flash')
    <ul class="nav nav-pills mb-3 gap-1">
        @foreach (['open' => 'Open', 'answered' => 'Answered', 'closed' => 'Closed', 'all' => 'All'] as $k => $label)
            <li class="nav-item"><a class="nav-link {{ $status === $k ? 'active' : '' }}" href="{{ route('tickets.index', ['status' => $k]) }}">{{ $label }} @if ($k !== 'all' && ($counts[$k] ?? 0))<span class="badge bg-light text-dark ms-1">{{ $counts[$k] }}</span>@endif</a></li>
        @endforeach
    </ul>
    <x-cb.card title="Messages" icon="ri-mail-line" :count="$tickets->total()" :flush="true">
        @if ($tickets->isEmpty())
            <div class="empty-state"><i class="ri-mail-check-line"></i><h6>Nothing here</h6><p>New messages from the contact page show up here.</p></div>
        @else
        <table class="cb-table stack">
            <thead><tr><th>#</th><th>From</th><th>Subject</th><th>About</th><th>Sent</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($tickets as $t)
                <tr>
                    <td data-label="#">{{ $t->id }}</td>
                    <td data-label="From"><span class="subject-name">{{ $t->name }}</span><div class="small text-muted">{{ $t->email }}{{ $t->church ? ' · ' . $t->church : '' }}</div></td>
                    <td data-label="Subject"><a href="{{ route('tickets.show', $t) }}">{{ $t->subject }}</a></td>
                    <td data-label="About" class="small">{{ $t->topicName() }}</td>
                    <td data-label="Sent" class="small text-muted">{{ $t->created_at->diffForHumans() }}</td>
                    <td data-label="Status"><span class="status-pill {{ ['open' => 'st-warning', 'answered' => 'st-success', 'closed' => 'st-muted'][$t->status] ?? 'st-muted' }}">{{ ucfirst($t->status) }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="p-3">{{ $tickets->links() }}</div>
        @endif
    </x-cb.card>
</div></div></div>
@endsection
