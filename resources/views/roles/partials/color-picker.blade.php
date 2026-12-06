@php $roleColors = ['#FFB020', '#4FC3F7', '#3DDC84', '#B98CFF', '#FF9F7A', '#FF6B5E', '#93A1B2']; $current = strtoupper($color ?? '#4FC3F7'); @endphp
<div class="d-flex gap-2 flex-wrap align-items-center">
    @foreach($roleColors as $c)
        <label class="m-0" style="cursor:pointer">
            <input type="radio" name="color" value="{{ $c }}" class="d-none role-color" @checked($current === $c)>
            <span class="d-inline-block rounded-circle role-swatch" style="width:26px;height:26px;background:{{ $c }};"></span>
        </label>
    @endforeach
</div>
