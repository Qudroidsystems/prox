@extends('layouts.master', ['pagetitle' => 'Versions to download'])
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">
    <x-cb.hero title="Versions to download" icon="ri-download-cloud-2-line" subtitle="The installers on the website's download buttons. The apps tell users when a newer version is out." />
    @include('sales.tabs')

    <x-cb.card title="Publish a new version" icon="ri-upload-cloud-2-line">
        <p class="text-muted small">Upload the .dmg or .exe (for example to this server's <code>public/downloads</code> folder) and paste its address.</p>
        <form method="POST" action="{{ route('sales.versions.add') }}" class="row g-2">@csrf
            <div class="col-md-2"><label class="form-label">App</label><select name="product" class="form-select">@foreach (config('xpro.products') as $k => $p)<option value="{{ $k }}">{{ $p['name'] }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">System</label><select name="platform" class="form-select"><option value="macos">Mac</option><option value="windows">Windows</option></select></div>
            <div class="col-md-2"><label class="form-label">Version</label><input name="version" class="form-control" placeholder="1.0.0" required></div>
            <div class="col-md-6"><label class="form-label">Installer address</label><input name="url" type="url" class="form-control" placeholder="https://…/downloads/SOLEDAYO-Xpro-1.0.0.dmg" required></div>
            <div class="col-12"><label class="form-label">What's new <span class="small text-muted">(optional)</span></label><textarea name="notes" rows="2" class="form-control"></textarea></div>
            <div class="col-12"><button class="btn btn-primary">Publish</button></div>
        </form>
    </x-cb.card>

    <x-cb.card title="Versions" icon="ri-download-cloud-2-line" :count="$releases->count()" :flush="true" class="mt-3">
        @if ($releases->isEmpty())
            <div class="empty-state"><i class="ri-download-cloud-2-line"></i><h6>No versions yet</h6><p>Until one is published the website shows "Coming soon".</p></div>
        @else
        <table class="cb-table stack">
            <thead><tr><th>App</th><th>System</th><th>Version</th><th>Address</th><th>Published</th><th></th></tr></thead>
            <tbody>
            @foreach ($releases as $r)
                <tr class="{{ $r->published ? '' : 'opacity-50' }}">
                    <td data-label="App">{{ \App\Support\Licensing::productName($r->product) }}</td>
                    <td data-label="System">{{ $r->platform === 'macos' ? 'Mac' : 'Windows' }}</td>
                    <td data-label="Version"><span class="subject-name">{{ $r->version }}</span></td>
                    <td data-label="Address" class="small text-muted text-break">{{ $r->url }}</td>
                    <td data-label="Published">{{ $r->created_at->format('j M Y') }}</td>
                    <td class="text-end"><form method="POST" action="{{ route('sales.versions.toggle', $r) }}">@csrf<button class="action-btn btn-open">{{ $r->published ? 'Hide' : 'Show' }}</button></form></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </x-cb.card>
</div></div></div>
@endsection
