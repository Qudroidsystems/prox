@extends('layouts.master', ['pagetitle' => 'Insights'])
@section('content')
@php
    $bars = function (array $series) {
        $max = max(1, max($series ?: [0]));
        return collect($series)->map(fn ($v, $d) => ['d' => $d, 'v' => $v, 'h' => round($v * 100 / $max)]);
    };
    $meter = fn ($v, $max) => $max > 0 ? round($v * 100 / $max) : 0;
@endphp
<style>
    .ins-bars { display: flex; align-items: flex-end; gap: 2px; height: 120px; }
    .ins-bars span { flex: 1; background: #3A3A3A; border-radius: 2px 2px 0 0; min-height: 1px; position: relative; }
    .ins-bars span:hover { background: #111; }
    .ins-meter { height: 6px; background: #EEE; border-radius: 3px; overflow: hidden; } .ins-meter i { display: block; height: 100%; background: #333; }
    .ins-stat { font-size: 26px; font-weight: 700; line-height: 1.1; }
</style>
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero title="Insights" icon="ri-line-chart-line" subtitle="Downloads, website visits, computers in use, trials becoming sales, AI use and crash reports. Only counts are kept: nothing identifies a visitor.">
        <x-slot:actions>
            @foreach ([7, 30, 90] as $d)<a class="cb-hero-btn {{ $days === $d ? 'active' : '' }}" href="{{ route('insights', ['days' => $d]) }}">{{ $d }} days</a>@endforeach
        </x-slot:actions>
    </x-cb.hero>
    @include('layouts.inc.flash')

    <div class="row g-3">
        @foreach ($totals as $label => $v)
            <div class="col-6 col-md-3"><x-cb.card><div class="text-muted small">{{ $label }}</div><div class="ins-stat">{{ is_numeric($v) ? number_format($v) : $v }}</div></x-cb.card></div>
        @endforeach
    </div>

    <div class="row g-3 mt-1">
        <div class="col-lg-6"><x-cb.card title="Downloads per day" icon="ri-download-2-line">
            <div class="ins-bars">@foreach ($bars($downloadsDaily) as $b)<span style="height: {{ max(1, $b['h']) }}%" title="{{ $b['d'] }}: {{ $b['v'] }}"></span>@endforeach</div>
            <div class="d-flex justify-content-between small text-muted mt-1"><span>{{ array_key_first($downloadsDaily) }}</span><span>today</span></div>
        </x-cb.card></div>
        <div class="col-lg-6"><x-cb.card title="Website page views per day" icon="ri-global-line">
            <div class="ins-bars">@foreach ($bars($visitsDaily) as $b)<span style="height: {{ max(1, $b['h']) }}%" title="{{ $b['d'] }}: {{ $b['v'] }}"></span>@endforeach</div>
            <div class="d-flex justify-content-between small text-muted mt-1"><span>{{ array_key_first($visitsDaily) }}</span><span>today</span></div>
        </x-cb.card></div>
    </div>

    <div class="row g-3 mt-1">
        @foreach ([['Downloads by system', 'ri-computer-line', $byPlatform], ['Downloads by country', 'ri-map-pin-line', $byCountry], ['Most viewed pages', 'ri-pages-line', $topPages], ['Computers in use by version', 'ri-git-branch-line', $versions]] as [$title, $icon, $rows])
            <div class="col-md-6 col-xl-3"><x-cb.card :title="$title" :icon="$icon">
                @forelse ($rows as $k => $n)
                    <div class="mb-2"><div class="d-flex justify-content-between small"><span class="text-truncate">{{ $k }}</span><b>{{ number_format($n) }}</b></div><div class="ins-meter"><i style="width: {{ $meter($n, $rows->max()) }}%"></i></div></div>
                @empty
                    <p class="text-muted small mb-0">Nothing yet.</p>
                @endforelse
            </x-cb.card></div>
        @endforeach
    </div>

    <div class="row g-3 mt-1">
        <div class="col-lg-7"><x-cb.card title="Sales, last 12 months" icon="ri-money-dollar-circle-line" :flush="true">
            <table class="cb-table"><thead><tr><th>Month</th><th>Orders</th><th>Naira</th><th>Dollars</th></tr></thead><tbody>
                @foreach (array_reverse($months, true) as $m => $row)
                    <tr><td>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $m)->format('M Y') }}</td><td>{{ $row['orders'] }}</td><td>₦{{ number_format($row['NGN']) }}</td><td>${{ number_format($row['USD']) }}</td></tr>
                @endforeach
            </tbody></table>
        </x-cb.card></div>
        <div class="col-lg-5"><x-cb.card title="AI use" icon="ri-sparkling-line">
            <p class="small text-muted">Today: <b>{{ $aiToday }}</b>{{ $aiLimit ? ' of ' . $aiLimit . ' allowed (AI_DAILY_LIMIT)' : '' }}</p>
            @forelse ($aiFeatures as $f => $row)
                <div class="mb-2"><div class="d-flex justify-content-between small"><span>{{ ucfirst($f) }}</span><span><b>{{ number_format($row['n']) }}</b> · {{ number_format($row['tokens']) }} tokens{{ $row['failed'] ? ' · ' . $row['failed'] . ' failed' : '' }}</span></div><div class="ins-meter"><i style="width: {{ $meter($row['n'], $aiFeatures->max('n')) }}%"></i></div></div>
            @empty
                <p class="text-muted small mb-0">No AI requests in this period.</p>
            @endforelse
        </x-cb.card></div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-lg-7"><x-cb.card title="Crashes not yet fixed" icon="ri-bug-line" :flush="true">
            @if ($crashes->isEmpty())
                <div class="empty-state"><i class="ri-shield-check-line"></i><h6>No open crashes</h6><p>The apps send crash reports to POST /api/v1/feedback.</p></div>
            @else
            <table class="cb-table stack"><thead><tr><th>Crash</th><th>Times</th><th>Newest version</th><th>Last</th><th></th></tr></thead><tbody>
                @foreach ($crashes as $c)
                    <tr>
                        <td data-label="Crash"><a href="{{ route('insights.report', $c->report) }}" class="font-monospace small">{{ \Illuminate\Support\Str::limit(strtok((string) $c->report?->stack, "\n") ?: ($c->report?->message ?? 'Crash'), 80) }}</a></td>
                        <td data-label="Times">{{ $c->n }}</td>
                        <td data-label="Version">{{ $c->version ?? '—' }}</td>
                        <td data-label="Last" class="small text-muted">{{ \Illuminate\Support\Carbon::parse($c->last_at)->diffForHumans() }}</td>
                        <td class="text-end"><form method="POST" action="{{ route('insights.report.status', $c->report) }}">@csrf<input type="hidden" name="status" value="fixed"><button class="action-btn btn-open">Fixed</button></form></td>
                    </tr>
                @endforeach
            </tbody></table>
            @endif
        </x-cb.card></div>
        <div class="col-lg-5"><x-cb.card title="Bugs, ideas and thanks from the apps" icon="ri-chat-smile-2-line">
            @forelse ($reports as $rep)
                <div class="border-bottom pb-2 mb-2">
                    <div class="d-flex justify-content-between small"><span class="status-pill {{ $rep->kind === 'bug' ? 'st-warning' : 'st-success' }}">{{ \App\Models\FeedbackReport::KINDS[$rep->kind] }}</span><span class="text-muted">{{ $rep->platform }} {{ $rep->version }} · {{ \Illuminate\Support\Carbon::parse($rep->created_at)->diffForHumans() }}</span></div>
                    <div class="mt-1">{{ \Illuminate\Support\Str::limit($rep->message, 220) }}</div>
                    <div class="d-flex gap-2 mt-1"><a class="small" href="{{ route('insights.report', $rep) }}">Open</a>@if ($rep->email)<a class="small" href="mailto:{{ $rep->email }}">Reply</a>@endif
                        <form method="POST" action="{{ route('insights.report.status', $rep) }}">@csrf<input type="hidden" name="status" value="seen"><button class="btn btn-link btn-sm p-0 small">Mark seen</button></form></div>
                </div>
            @empty
                <p class="text-muted small mb-0">Nothing new.</p>
            @endforelse
        </x-cb.card></div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-md-6"><x-cb.card title="Most downloaded in the library" icon="ri-folder-music-line">
            @forelse ($library as $i)<div class="d-flex justify-content-between small mb-1"><span>{{ $i->title }}</span><b>{{ number_format($i->downloads) }}</b></div>@empty<p class="text-muted small mb-0">The library is empty.</p>@endforelse
        </x-cb.card></div>
        <div class="col-md-6"><x-cb.card title="Most read help guides" icon="ri-book-open-line">
            @forelse ($guides as $g)<div class="d-flex justify-content-between small mb-1"><span>{{ $g->title }}</span><b>{{ number_format($g->views) }}</b></div>@empty<p class="text-muted small mb-0">No guides yet.</p>@endforelse
        </x-cb.card></div>
    </div>
</div></div></div>
@endsection
