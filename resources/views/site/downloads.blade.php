@extends('site.layout', ['title' => 'Downloads', 'description' => 'Download SoleXpro and SOLEDAYO X for Mac and Windows.'])
@section('content')
@php
    $req = ['macos' => 'macOS 11 or later', 'windows' => 'Windows 10 and 11 · 64-bit', 'linux' => 'Ubuntu 22.04 or later'];
    $slug = fn ($p) => $p === 'macos' ? 'mac' : $p;
@endphp
<section class="page-head" style="padding-bottom: 24px">
    <div class="bg-grid"></div>
    <div class="wrap reveal" style="position: relative">
        <span class="kicker">Downloads</span>
        <h1>Take it to the desk tonight</h1>
        <p class="lead" style="max-width: 680px">Pick the installer for the computer at the media desk. Every app starts with a {{ config('xpro.trial_days') }}-day trial with every feature; a licence key turns the same app into the full version.</p>
    </div>
</section>

<section style="padding-top: 0">
    <div class="wrap">
        @foreach ($products as $key => $p)
            @php $route = $key === 'timer' ? 'timer.download' : 'download'; $platforms = collect(['macos', 'windows', 'linux'])->filter(fn ($os) => $os !== 'linux' || ! empty($p['builds'][$os])); @endphp
            <div class="dl-product reveal" id="{{ $key }}">
                <div class="dl-head">
                    <span class="name">{{ config("xpro.products.$key.name") }}</span>
                    <span class="pill">{{ $p['version'] ? 'V' . $p['version'] : 'SOON' }}</span>
                    <span class="dim" style="font-size: 14px">{{ ucfirst(config("xpro.products.$key.what")) }}</span>
                    <a href="{{ route('changelog', $key === 'xpro' ? [] : ['app' => $key]) }}" style="margin-left: auto; font-size: 14px">Release notes</a>
                </div>
                <div class="dl-cols" style="grid-template-columns: repeat({{ $platforms->count() }}, minmax(0, 1fr))">
                    @foreach ($platforms as $os)
                        <div class="dl-col">
                            <h3>{{ \App\Models\Release::PLATFORMS[$os] }}</h3>
                            <div class="req">{{ $req[$os] }}</div>
                            @forelse ($p['builds'][$os] ?? [] as $r)
                                <a class="dl-link" href="{{ route($route, [$slug($os), $r->arch]) }}">
                                    <span>{{ $r->arch === 'universal' ? ($os === 'macos' ? 'Universal' : 'Installer') : ($os === 'macos' ? $r->archName() : ($r->arch === 'arm64' ? 'ARM64' : '64-bit')) }} ({{ $r->fileType() }})</span>
                                    <small>{{ $r->sizeLabel() ?? strtoupper($r->arch) }}</small>
                                </a>
                                @if ($r->sha256)<div class="dim" style="font-family: var(--mono); font-size: 10px; word-break: break-all; margin: -2px 0 10px">SHA-256 {{ $r->sha256 }}</div>@endif
                            @empty
                                <span class="pill pill-amber">Coming soon</span>
                            @endforelse
                        </div>
                    @endforeach
                </div>
                @if ($p['beta']->isNotEmpty())
                    <div style="padding: 16px 24px; border-top: 1px solid var(--line)">
                        <b>Try the next version early</b> <span class="pill">BETA {{ $p['beta']->first()->version }}</span>
                        <div class="row" style="margin-top: 10px; gap: 8px">
                            @foreach ($p['beta'] as $r)
                                <a class="btn btn-line btn-sm" href="{{ $r->url }}" rel="nofollow">{{ $r->platformName() }} · {{ $r->archName() }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
                @if ($p['older']->isNotEmpty())
                    <details style="padding: 16px 24px; border-top: 1px solid var(--line)">
                        <summary style="cursor: pointer; color: var(--muted)">Older versions</summary>
                        <div class="table" style="margin-top: 12px"><table>
                            @foreach ($p['older'] as $r)
                                <tr><td class="key">{{ $r->version }}</td><td>{{ $r->platformName() }} · {{ $r->archName() }}</td><td class="dim">{{ $r->created_at->format('j M Y') }}</td><td style="text-align: right"><a href="{{ $r->url }}" rel="nofollow">Download</a></td></tr>
                            @endforeach
                        </table></div>
                    </details>
                @endif
            </div>
        @endforeach

        <div class="grid3" style="margin-top: 32px">
            <div class="card reveal"><span class="kicker">Mac</span><p class="muted" style="margin: 0">Open the .dmg and drag SoleXpro into Applications. Not sure which chip? Apple menu › About This Mac: "Apple M…" is Apple silicon.</p></div>
            <div class="card reveal"><span class="kicker">Windows</span><p class="muted" style="margin: 0">Run the installer. If Windows SmartScreen asks, choose "More info" then "Run anyway". SoleXpro updates itself when a new version is out.</p></div>
            <div class="card reveal"><span class="kicker">Phones</span><p class="muted" style="margin: 0">SOLEDAYO Connect and the phone remote need no download: open the address SoleXpro shows on any phone on the church Wi-Fi.</p></div>
        </div>
    </div>
</section>
@endsection
