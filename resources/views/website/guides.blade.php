@extends('layouts.master', ['pagetitle' => 'Help guides'])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero title="Help guides" icon="ri-book-open-line" subtitle="The guides and video tutorials on the website's Help page. Write them in Markdown: ## for a heading, - for a list, **bold**, [link](https://…), ![picture](https://…)." >
        <x-slot:actions><a class="cb-hero-btn" href="{{ route('help') }}" target="_blank"><i class="ri-external-link-line"></i>Open Help</a></x-slot:actions>
    </x-cb.hero>
    @include('layouts.inc.flash')
    <div class="row g-3">
        <div class="col-lg-7">
            <x-cb.card :title="$edit ? 'Edit “' . $edit->title . '”' : 'New guide'" icon="ri-edit-2-line">
                <form method="POST" action="{{ $edit ? route('guides.update', $edit->id) : route('guides.store') }}" class="row g-2">@csrf
                    @if ($edit) @method('PUT') @endif
                    <div class="col-md-8"><label class="form-label">Title</label><input name="title" class="form-control" required maxlength="160" value="{{ old('title', $edit?->title) }}" placeholder="Set up the stage display"></div>
                    <div class="col-md-4"><label class="form-label">Section</label><input name="category" class="form-control" required maxlength="60" list="cats" value="{{ old('category', $edit?->category ?? 'Getting started') }}">
                        <datalist id="cats">@foreach ($guides->pluck('category')->merge(['Getting started', 'Songs', 'Scripture', 'Screens and outputs', 'Livestream', 'Licences and accounts', 'Troubleshooting'])->unique() as $c)<option value="{{ $c }}">@endforeach</datalist></div>
                    <div class="col-md-4"><label class="form-label">App</label><select name="product" class="form-select">@foreach (config('xpro.products') as $k => $p)<option value="{{ $k }}" @selected(old('product', $edit?->product) === $k)>{{ $p['name'] }}</option>@endforeach</select></div>
                    <div class="col-md-5"><label class="form-label">Video <span class="small text-muted">(YouTube link, optional)</span></label><input name="video_url" type="url" class="form-control" value="{{ old('video_url', $edit?->video_url) }}"></div>
                    <div class="col-md-3"><label class="form-label">Order</label><input name="position" type="number" min="0" class="form-control" value="{{ old('position', $edit?->position ?? 100) }}"></div>
                    <div class="col-12"><label class="form-label">Short summary <span class="small text-muted">(shown in the list)</span></label><input name="summary" class="form-control" maxlength="300" value="{{ old('summary', $edit?->summary) }}"></div>
                    <div class="col-12"><label class="form-label">Guide (Markdown)</label><textarea name="body" rows="16" class="form-control font-monospace" required>{{ old('body', $edit?->body) }}</textarea></div>
                    <div class="col-12 form-check form-switch ms-2"><input class="form-check-input" type="checkbox" name="published" value="1" id="gp" @checked(old('published', $edit?->published ?? true))><label class="form-check-label" for="gp">Show on the website</label></div>
                    <div class="col-12 d-flex gap-2">
                        <button class="btn btn-primary">Save</button>
                        @if ($edit)<a class="btn btn-light" href="{{ route('help.guide', $edit) }}" target="_blank">View</a><a class="btn btn-light" href="{{ route('guides.index') }}">New guide</a>@endif
                    </div>
                </form>
                @if ($edit)
                    <form method="POST" action="{{ route('guides.destroy', $edit->id) }}" class="mt-3" onsubmit="return confirm('Delete this guide?')">@csrf @method('DELETE')<button class="action-btn btn-danger-soft"><i class="ri-delete-bin-line"></i> Delete guide</button></form>
                @endif
            </x-cb.card>
        </div>
        <div class="col-lg-5">
            <x-cb.card title="Guides" icon="ri-book-2-line" :count="$guides->count()" :flush="true">
                @if ($guides->isEmpty())
                    <div class="empty-state"><i class="ri-book-open-line"></i><h6>No guides yet</h6><p>Start with "Install SoleXpro", "Your first service" and "Show the stage display".</p></div>
                @else
                <table class="cb-table">
                    <tbody>
                    @foreach ($guides as $g)
                        <tr class="{{ $g->published ? '' : 'opacity-50' }}">
                            <td><a href="{{ route('guides.edit', $g->id) }}" class="subject-name">{{ $g->title }}</a><div class="small text-muted">{{ $g->category }} · {{ $g->views }} views</div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @endif
            </x-cb.card>
        </div>
    </div>
</div></div></div>
@endsection
