{{-- One plan: name, price, what it includes, and its Buy button. --}}
<div @class(['card', 'plan', 'reveal', 'featured' => ! empty($p['featured'])])>
    <div style="display: flex; justify-content: space-between; align-items: center">
        <span class="mono" style="color: {{ ! empty($p['featured']) ? 'var(--white)' : 'var(--muted)' }}">{{ $p['name'] }}</span>
        @if (! empty($p['badge']))<span class="pill pill-green">{{ $p['badge'] }}</span>@endif
    </div>
    <div><span class="price">{{ $p['ngn'] > 0 ? '₦' . number_format($p['ngn']) : 'Price soon' }}</span> <span class="dim">{{ ! empty($p['renewal']) ? 'a year' : 'once' }}</span></div>
    @if ($p['usd'] > 0)<div class="dim" style="font-size: 14px; margin-top: -8px">or ${{ number_format($p['usd']) }} outside Nigeria</div>@endif
    <ul>@foreach ($p['features'] as $f)<li>{{ $f }}</li>@endforeach</ul>
    <a @class(['btn', 'btn-gold' => ! empty($p['featured']), 'btn-line' => empty($p['featured'])]) href="{{ route('buy', $key) }}">{{ ! empty($p['renewal']) ? 'Renew updates' : 'Buy ' . $p['name'] }}</a>
</div>
