@extends('layouts.master', ['pagetitle' => 'Report #' . $report->id])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero :title="(\App\Models\FeedbackReport::KINDS[$report->kind] ?? $report->kind) . ' #' . $report->id" icon="ri-bug-line" :subtitle="trim(\App\Support\Licensing::productName($report->product) . ' ' . $report->version . ' · ' . $report->platform . ' ' . $report->os_version) . ' · ' . \Illuminate\Support\Carbon::parse($report->created_at)->format('j M Y, H:i')">
        <x-slot:actions><a class="cb-hero-btn" href="{{ route('insights') }}"><i class="ri-arrow-left-line"></i>Insights</a></x-slot:actions>
    </x-cb.hero>
    @include('layouts.inc.flash')
    <div class="row g-3">
        <div class="col-lg-8">
            @if ($report->message)<x-cb.card title="What they wrote" icon="ri-chat-1-line"><div style="white-space: pre-wrap">{{ $report->message }}</div></x-cb.card>@endif
            @if ($report->stack)<x-cb.card title="Stack" icon="ri-code-line" class="mt-3"><pre class="small mb-0" style="white-space: pre-wrap">{{ $report->stack }}</pre></x-cb.card>@endif
            @if ($report->meta)<x-cb.card title="Details from the app" icon="ri-information-line" class="mt-3"><pre class="small mb-0">{{ json_encode($report->meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre></x-cb.card>@endif
        </div>
        <div class="col-lg-4">
            <x-cb.card title="Status" icon="ri-flag-line">
                <p class="small text-muted">{{ $same > 1 ? "The same fault was reported $same times." : 'Reported once.' }} @if ($report->email)From <a href="mailto:{{ $report->email }}">{{ $report->email }}</a>.@endif</p>
                @foreach ($versions as $v => $n)<div class="small">Version {{ $v ?: '?' }}: {{ $n }}</div>@endforeach
                <form method="POST" action="{{ route('insights.report.status', $report) }}" class="d-flex gap-2 mt-2">@csrf
                    <select name="status" class="form-select">@foreach (['new' => 'New', 'seen' => 'Seen', 'fixed' => 'Fixed'] as $k => $n)<option value="{{ $k }}" @selected($report->status === $k)>{{ $n }}</option>@endforeach</select>
                    <button class="btn btn-light">Save</button>
                </form>
            </x-cb.card>
        </div>
    </div>
</div></div></div>
@endsection
