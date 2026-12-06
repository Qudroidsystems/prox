{{-- Permission checkboxes grouped as in config/prox.php. Needs $catalog and $has (array of keys). --}}
<div class="row g-3">
@foreach($catalog as $group => $items)
    <div class="col-md-6">
        <div class="border rounded-3 p-3 h-100 perm-group">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-bold small text-uppercase text-muted">{{ $group }}</span>
                <button type="button" class="btn btn-link btn-sm p-0 perm-all">All / none</button>
            </div>
            @foreach($items as $key => $label)
                <div class="form-check mb-1">
                    <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $key }}" id="p-{{ $idPrefix ?? 'x' }}-{{ $key }}" @checked(in_array($key, $has ?? []))>
                    <label class="form-check-label small" for="p-{{ $idPrefix ?? 'x' }}-{{ $key }}">{{ $label }}</label>
                </div>
            @endforeach
        </div>
    </div>
@endforeach
</div>
