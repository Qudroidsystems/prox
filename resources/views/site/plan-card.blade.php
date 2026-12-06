{{-- One plan: name, price, what it includes, and its Buy button. --}}
<div @class(['card', 'plan', 'featured' => ! empty($p['featured'])])>
    <div style="display: flex; justify-content: space-between; align-items: center">
        <b style="letter-spacing: 1px; color: {{ ! empty($p['featured']) ? 'var(--gold)' : 'var(--muted)' }}">{{ strtoupper($p['name']) }}</b>
        @if (! empty($p['badge']))<span class="pill" style="background: var(--gold); color: #0B0F18">{{ $p['badge'] }}</span>@endif
    </div>
    <div><span class="price">{{ $p['ngn'] > 0 ? '₦' . number_format($p['ngn']) : 'Price soon' }}</span> <span class="dim">{{ ! empty($p['renewal']) ? 'a year' : 'once' }}</span></div>
    @if ($p['usd'] > 0)<div class="dim" style="font-size: 14px">or ${{ number_format($p['usd']) }} outside Nigeria</div>@endif
    <ul>@foreach ($p['features'] as $f)<li>{{ $f }}</li>@endforeach</ul>
    <a @class(['btn', 'btn-gold' => ! empty($p['featured']), 'btn-line' => empty($p['featured'])]) href="{{ route('buy', $key) }}">{{ ! empty($p['renewal']) ? 'Renew updates' : 'Buy ' . $p['name'] }}</a>
</div>
