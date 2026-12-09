@extends('layouts.master', ['pagetitle' => 'Versions to download'])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero title="Versions to download" icon="ri-download-cloud-2-line" subtitle="The installers on the website's download buttons. The apps ask this list whether a newer version is out, and can be told to update." />
    @include('sales.tabs')

    <x-cb.card title="Publish a new version" icon="ri-upload-cloud-2-line">
        <p class="text-muted small">Upload the .dmg / .exe (for example to this server's <code>public/downloads</code> folder) and paste its address. One line per installer: a Mac version usually has an Apple silicon and an Intel installer, or one Universal installer.</p>
        <form method="POST" action="{{ route('sales.versions.add') }}" class="row g-2">@csrf
            <div class="col-md-2"><label class="form-label">App</label><select name="product" class="form-select">@foreach (config('xpro.products') as $k => $p)<option value="{{ $k }}">{{ $p['name'] }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">System</label><select name="platform" class="form-select">@foreach (\App\Models\Release::PLATFORMS as $k => $n)<option value="{{ $k }}">{{ $n }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Chip</label><select name="arch" class="form-select">@foreach (\App\Models\Release::ARCHES as $k => $n)<option value="{{ $k }}">{{ $n }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Channel</label><select name="channel" class="form-select"><option value="stable">Everyone</option><option value="beta">Beta testers</option></select></div>
            <div class="col-md-2"><label class="form-label">Version</label><input name="version" class="form-control" placeholder="1.0.0" required value="{{ old('version') }}"></div>
            <div class="col-md-2"><label class="form-label">Size (MB)</label><input name="size_mb" type="number" step="0.1" min="0" class="form-control" value="{{ old('size_mb') }}"></div>
            <div class="col-md-6"><label class="form-label">Installer address</label><input name="url" type="url" class="form-control" placeholder="https://…/downloads/SoleXpro-1.0.0-arm64.dmg" required value="{{ old('url') }}"></div>
            <div class="col-md-6"><label class="form-label">Headline <span class="small text-muted">(optional: "Crew chat and faster Bible search")</span></label><input name="title" class="form-control" maxlength="160" value="{{ old('title') }}"></div>
            <div class="col-md-8"><label class="form-label">SHA-256 checksum <span class="small text-muted">(optional: <code>shasum -a 256 file</code>)</span></label><input name="sha256" class="form-control font-monospace" maxlength="64" value="{{ old('sha256') }}"></div>
            <div class="col-md-4"><label class="form-label">Needs at least <span class="small text-muted">(optional)</span></label><input name="min_os" class="form-control" placeholder="macOS 11" maxlength="40" value="{{ old('min_os') }}"></div>
            <div class="col-12"><label class="form-label">What's new <span class="small text-muted">(one change per line, starting with "-": shown on the website and in the app)</span></label><textarea name="notes" rows="4" class="form-control">{{ old('notes') }}</textarea></div>
            <div class="col-12 form-check form-switch ms-2"><input class="form-check-input" type="checkbox" name="mandatory" value="1" id="mand"><label class="form-check-label" for="mand">Everyone must install this update (a serious fix)</label></div>
            <div class="col-12"><button class="btn btn-primary">Publish</button></div>
        </form>
    </x-cb.card>

    <x-cb.card title="Versions" icon="ri-download-cloud-2-line" :count="$releases->count()" :flush="true" class="mt-3">
        @if ($releases->isEmpty())
            <div class="empty-state"><i class="ri-download-cloud-2-line"></i><h6>No versions yet</h6><p>Until one is published the website shows "Coming soon".</p></div>
        @else
        <table class="cb-table stack">
            <thead><tr><th>App</th><th>Version</th><th>System</th><th>Downloads</th><th>Published</th><th></th></tr></thead>
            <tbody>
            @foreach ($releases as $r)
                <tr class="{{ $r->published ? '' : 'opacity-50' }}">
                    <td data-label="App">{{ \App\Support\Licensing::productName($r->product) }}</td>
                    <td data-label="Version"><span class="subject-name">{{ $r->version }}</span>
                        @if ($r->channel === 'beta')<span class="status-pill st-warning">Beta</span>@endif
                        @if ($r->mandatory)<span class="status-pill st-danger">Must install</span>@endif
                        @if ($r->title)<div class="small text-muted">{{ $r->title }}</div>@endif</td>
                    <td data-label="System">{{ $r->platformName() }} · {{ $r->archName() }}@if ($r->sizeLabel())<div class="small text-muted">{{ $r->sizeLabel() }}</div>@endif<div class="small text-muted text-break">{{ $r->url }}</div></td>
                    <td data-label="Downloads">{{ number_format($r->downloads) }}</td>
                    <td data-label="Published">{{ $r->created_at->format('j M Y') }}</td>
                    <td class="text-end text-nowrap">
                        <button class="action-btn btn-open" type="button" data-bs-toggle="collapse" data-bs-target="#rel{{ $r->id }}"><i class="ri-pencil-line"></i>Notes</button>
                        <form method="POST" action="{{ route('sales.versions.toggle', $r) }}" class="d-inline">@csrf<button class="action-btn btn-open">{{ $r->published ? 'Hide' : 'Show' }}</button></form>
                    </td>
                </tr>
                <tr class="collapse" id="rel{{ $r->id }}"><td colspan="6">
                    <form method="POST" action="{{ route('sales.versions.update', $r) }}" class="row g-2">@csrf @method('PUT')
                        <div class="col-md-6"><input name="title" class="form-control" placeholder="Headline" value="{{ $r->title }}"></div>
                        <div class="col-md-3"><select name="channel" class="form-select"><option value="stable" @selected($r->channel === 'stable')>Everyone</option><option value="beta" @selected($r->channel === 'beta')>Beta testers</option></select></div>
                        <div class="col-md-3 form-check form-switch pt-2 ps-5"><input class="form-check-input" type="checkbox" name="mandatory" value="1" @checked($r->mandatory)><label class="form-check-label">Must install</label></div>
                        <div class="col-12"><textarea name="notes" rows="3" class="form-control">{{ $r->notes }}</textarea></div>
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
