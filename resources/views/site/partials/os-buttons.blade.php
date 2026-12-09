{{-- One button per installer of the newest version ($builds: platform → releases), "coming soon" when a system has none. --}}
@php
    $route = ($product ?? 'xpro') === 'timer' ? 'timer.download' : 'download';
    $slug = fn ($p) => $p === 'macos' ? 'mac' : $p;
    $buttons = [];
    foreach (['macos', 'windows', 'linux'] as $p) {
        foreach ($builds[$p] ?? [] as $r) {
            $buttons[] = ['os' => $p, 'name' => $r->platformName(), 'sub' => $r->arch === 'universal' ? ($p === 'macos' ? 'Apple silicon + Intel' : 'Installer') : ($r->arch === 'arm64' ? ($p === 'macos' ? 'Apple silicon' : 'ARM64') : ($p === 'macos' ? 'Intel' : 'x64 installer')), 'url' => route($route, [$slug($p), $r->arch])];
        }
        if (empty($builds[$p]) && $p !== 'linux') {
            $buttons[] = ['os' => $p, 'name' => \App\Models\Release::PLATFORMS[$p], 'sub' => 'Coming soon', 'url' => null];
        }
    }
@endphp
<div class="os-buttons">
    @foreach ($buttons as $i => $b)
        @if ($b['url'])
            <a @class(['os-btn', 'main' => $i === 0]) href="{{ $b['url'] }}">@include('site.partials.os-icon', ['os' => $b['os']])<span><span class="os">{{ $b['name'] }}</span><span class="sub">{{ $b['sub'] }}</span></span></a>
        @else
            <span class="os-btn soon">@include('site.partials.os-icon', ['os' => $b['os']])<span><span class="os">{{ $b['name'] }}</span><span class="sub">{{ $b['sub'] }}</span></span></span>
        @endif
    @endforeach
</div>
