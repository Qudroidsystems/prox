{{-- SOLEDAYO Xpro sidebar: only what the signed-in person's role allows. --}}
<li class="menu-title"><span>Menu</span></li>
@php $navSection = null; @endphp
@foreach(\App\Support\ProxNav::visible() as [$label, $route, $icon, $perm, $section])
    @if($section !== $navSection && $section !== 'Dashboards')
        <li class="menu-title"><span>{{ $section }}</span></li>
        @php $navSection = $section; @endphp
    @endif
    <li class="nav-item">
        <a class="nav-link menu-link {{ request()->routeIs(\Illuminate\Support\Str::before($route, '.') . '*') ? 'active' : '' }}" href="{{ route($route) }}">
            <i class="{{ $icon }}"></i> <span>{{ $label }}</span>
        </a>
    </li>
@endforeach
