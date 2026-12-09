<ul class="nav nav-pills mb-3 gap-1">
    @foreach (['sales.overview' => 'Overview', 'sales.licences' => 'Licences', 'sales.payments' => 'Payments', 'sales.trials' => 'Trials', 'sales.coupons' => 'Discount codes', 'sales.versions' => 'Versions to download'] as $r => $label)
        <li class="nav-item"><a class="nav-link {{ request()->routeIs($r) ? 'active' : '' }}" href="{{ route($r) }}">{{ $label }}</a></li>
    @endforeach
    <li class="nav-item ms-auto"><a class="nav-link" href="{{ route('home') }}" target="_blank"><i class="ri-external-link-line"></i> Open the website</a></li>
</ul>
@include('layouts.inc.flash')
