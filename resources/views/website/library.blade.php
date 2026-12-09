@extends('layouts.master', ['pagetitle' => 'Library'])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero title="Library" icon="ri-folder-music-line" subtitle="Song packs, Bible translations, themes and media that SoleXpro can download by itself (Library › Online in the app). Free items are also on the website's Library page; licensed items need an active licence." >
        <x-slot:actions><a class="cb-hero-btn" href="{{ route('library') }}" target="_blank"><i class="ri-external-link-line"></i>Open the Library page</a></x-slot:actions>
    </x-cb.hero>
    @include('layouts.inc.flash')
    <x-cb.card title="Add to the library" icon="ri-upload-2-line">
        <form method="POST" action="{{ route('library.store') }}" enctype="multipart/form-data" class="row g-2">@csrf
            <div class="col-md-3"><label class="form-label">Kind</label><select name="kind" class="form-select">@foreach (\App\Models\LibraryItem::KINDS as $k => $n)<option value="{{ $k }}" @selected(old('kind') === $k)>{{ $n }}</option>@endforeach</select></div>
            <div class="col-md-5"><label class="form-label">Title</label><input name="title" class="form-control" required maxlength="160" value="{{ old('title') }}" placeholder="Yoruba hymns (Iwe Orin)"></div>
            <div class="col-md-2"><label class="form-label">Language</label><input name="language" class="form-control" maxlength="40" value="{{ old('language') }}" placeholder="Yoruba"></div>
            <div class="col-md-2"><label class="form-label">App</label><select name="product" class="form-select">@foreach (config('xpro.products') as $k => $p)<option value="{{ $k }}">{{ $p['name'] }}</option>@endforeach</select></div>
            <div class="col-12"><label class="form-label">Description <span class="small text-muted">(optional)</span></label><input name="description" class="form-control" maxlength="2000" value="{{ old('description') }}"></div>
            <div class="col-md-4"><label class="form-label">File</label><input name="file" type="file" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">…or its address</label><input name="url" type="url" class="form-control" value="{{ old('url') }}" placeholder="https://…"></div>
            <div class="col-md-2"><label class="form-label">Who can download</label><select name="access" class="form-select"><option value="free">Everyone</option><option value="licensed">Licensed churches</option></select></div>
            <div class="col-md-2"><label class="form-label">Songs / books in it</label><input name="item_count" type="number" min="0" class="form-control" value="{{ old('item_count') }}"></div>
            <div class="col-md-2"><label class="form-label">Version</label><input name="version" class="form-control" value="{{ old('version', '1.0.0') }}"></div>
            <div class="col-md-3"><label class="form-label">Needs SoleXpro <span class="small text-muted">(optional)</span></label><input name="min_app" class="form-control" placeholder="3.5.0" value="{{ old('min_app') }}"></div>
            <div class="col-12"><button class="btn btn-primary">Add</button> <span class="small text-muted ms-2">Song packs: an EasyWorship, OpenLyrics or ChordPro export zipped. Bibles: the app's Bible file.</span></div>
        </form>
    </x-cb.card>
    <x-cb.card title="In the library" icon="ri-stack-line" :count="$items->count()" :flush="true" class="mt-3">
        @if ($items->isEmpty())
            <div class="empty-state"><i class="ri-folder-music-line"></i><h6>Nothing yet</h6><p>Add a hymn pack, a Bible translation or a set of backgrounds.</p></div>
        @else
        <table class="cb-table stack">
            <thead><tr><th>Item</th><th>Kind</th><th>Access</th><th>Size</th><th>Downloads</th><th></th></tr></thead>
            <tbody>
            @foreach ($items as $i)
                <tr class="{{ $i->published ? '' : 'opacity-50' }}">
                    <td data-label="Item"><span class="subject-name">{{ $i->title }}</span> <span class="small text-muted">v{{ $i->version }}{{ $i->language ? ' · ' . $i->language : '' }}</span>@if ($i->description)<div class="small text-muted">{{ $i->description }}</div>@endif</td>
                    <td data-label="Kind">{{ $i->kindName() }}@if ($i->item_count)<div class="small text-muted">{{ number_format($i->item_count) }} inside</div>@endif</td>
                    <td data-label="Access"><span class="status-pill {{ $i->isFree() ? 'st-success' : 'st-warning' }}">{{ $i->isFree() ? 'Everyone' : 'Licensed' }}</span></td>
                    <td data-label="Size">{{ $i->sizeLabel() ?? 'Link' }}</td>
                    <td data-label="Downloads">{{ number_format($i->downloads) }}</td>
                    <td class="text-end text-nowrap">
                        <button class="action-btn btn-open" type="button" data-bs-toggle="collapse" data-bs-target="#lib{{ $i->id }}"><i class="ri-pencil-line"></i>Edit</button>
                        <form method="POST" action="{{ route('library.destroy', $i) }}" class="d-inline" onsubmit="return confirm('Remove {{ addslashes($i->title) }} from the library?')">@csrf @method('DELETE')<button class="action-btn btn-danger-soft"><i class="ri-delete-bin-line"></i></button></form>
                    </td>
                </tr>
                <tr class="collapse" id="lib{{ $i->id }}"><td colspan="6">
                    <form method="POST" action="{{ route('library.update', $i) }}" class="row g-2">@csrf @method('PUT')
                        <div class="col-md-5"><input name="title" class="form-control" value="{{ $i->title }}" required></div>
                        <div class="col-md-2"><input name="version" class="form-control" value="{{ $i->version }}"></div>
                        <div class="col-md-3"><select name="access" class="form-select"><option value="free" @selected($i->isFree())>Everyone</option><option value="licensed" @selected(! $i->isFree())>Licensed churches</option></select></div>
                        <div class="col-md-2 form-check form-switch pt-2 ps-5"><input class="form-check-input" type="checkbox" name="published" value="1" @checked($i->published)><label class="form-check-label">Shown</label></div>
                        <div class="col-12"><input name="description" class="form-control" value="{{ $i->description }}" placeholder="Description"></div>
                        <div class="col-12"><button class="btn btn-primary btn-sm">Save</button></div>
                    </form>
                </td></tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </x-cb.card>
</div></div></div>
@endsection
