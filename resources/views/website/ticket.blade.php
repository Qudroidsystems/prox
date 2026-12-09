@extends('layouts.master', ['pagetitle' => 'Message #' . $t->id])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero :title="'#' . $t->id . ' · ' . $t->subject" icon="ri-mail-open-line" :subtitle="$t->topicName() . ' · from ' . $t->name . ' <' . $t->email . '>' . ($t->church ? ' · ' . $t->church : '') . ' · ' . $t->created_at->format('j M Y, H:i')">
        <x-slot:actions><a class="cb-hero-btn" href="{{ route('tickets.index') }}"><i class="ri-arrow-left-line"></i>All messages</a></x-slot:actions>
    </x-cb.hero>
    @include('layouts.inc.flash')
    <div class="row g-3">
        <div class="col-lg-8">
            <x-cb.card title="Their message" icon="ri-chat-1-line"><div style="white-space: pre-wrap">{{ $t->message }}</div></x-cb.card>
            @if ($t->reply)
                <x-cb.card title="Our answer · {{ $t->replied_at?->format('j M Y, H:i') }}" icon="ri-reply-line" class="mt-3"><div style="white-space: pre-wrap">{{ $t->reply }}</div></x-cb.card>
            @endif
            <x-cb.card :title="$t->reply ? 'Answer again' : 'Answer'" icon="ri-send-plane-line" class="mt-3">
                <form method="POST" action="{{ route('tickets.reply', $t) }}">@csrf
                    <textarea name="reply" rows="8" class="form-control" required placeholder="Hello {{ $t->name }},">{{ old('reply') }}</textarea>
                    <button class="btn btn-primary mt-2">Send by email</button>
                </form>
            </x-cb.card>
        </div>
        <div class="col-lg-4">
            <x-cb.card title="Status" icon="ri-flag-line">
                <form method="POST" action="{{ route('tickets.status', $t) }}" class="d-flex gap-2">@csrf
                    <select name="status" class="form-select">@foreach (['open', 'answered', 'closed'] as $s)<option value="{{ $s }}" @selected($t->status === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
                    <button class="btn btn-light">Save</button>
                </form>
            </x-cb.card>
            <x-cb.card title="Their licences" icon="ri-key-2-line" class="mt-3">
                @forelse ($t->customer?->licenses ?? [] as $l)
                    <div class="mb-2"><span class="font-monospace">{{ $l->key }}</span><div class="small text-muted">{{ $l->productName() }} · {{ $l->planName() }} · {{ $l->status }} · updates until {{ $l->updates_until?->format('j M Y') ?? '—' }}</div></div>
                @empty
                    <p class="text-muted small mb-0">{{ $t->customer ? 'No licence yet.' : 'They were not signed in to a website account.' }}</p>
                @endforelse
            </x-cb.card>
        </div>
    </div>
</div></div></div>
@endsection
