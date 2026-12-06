@extends('layouts.master')
@section('content')
<style>
    .role-swatch { box-shadow: 0 0 0 2px transparent; transition: box-shadow .15s; }
    .role-color:checked + .role-swatch { box-shadow: 0 0 0 2px #fff, 0 0 0 4px #334155; }
</style>
<div class="main-content"><div class="page-content"><div class="container-fluid">

    <x-cb.hero :title="$role->name" icon="ri-shield-user-line" :subtitle="$role->description ?: 'Tick what this role may do, then save.'" :back="route('roles.index')" back-label="All roles">
        <x-slot:pills>
            <span class="cb-meta-pill"><span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:{{ $role->color }}"></span>{{ $role->color }}</span>
            <span class="cb-meta-pill"><i class="ri-team-line"></i>{{ $members->pluck('user_id')->unique()->count() }} people</span>
            <span class="cb-meta-pill"><i class="ri-lock-2-line"></i>{{ count($has) }} permissions</span>
        </x-slot:pills>
    </x-cb.hero>

    @include('layouts.inc.flash')

    <div class="row g-4">
        <div class="col-xl-7">
            <form method="POST" action="{{ route('roles.update', $role) }}">@csrf @method('PUT')
                <x-cb.card title="Role" icon="ri-settings-4-line">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name', $role->name) }}" required maxlength="80"></div>
                        <div class="col-md-6"><label class="form-label">Colour</label>@include('roles.partials.color-picker', ['color' => $role->color])</div>
                        <div class="col-12"><label class="form-label">What it is for</label><input name="description" class="form-control" value="{{ old('description', $role->description) }}" maxlength="255"></div>
                    </div>
                    @include('roles.partials.permission-picker', ['idPrefix' => 'r' . $role->id])
                    <div class="d-flex justify-content-between mt-4">
                        <button class="btn btn-primary"><i class="ri-save-line me-1"></i>Save role</button>
                    </div>
                </x-cb.card>
            </form>
            <form method="POST" action="{{ route('roles.destroy', $role) }}" onsubmit="return confirm('Delete the role {{ addslashes($role->name) }}? People lose it.')">@csrf @method('DELETE')
                <button class="action-btn btn-danger-soft"><i class="ri-delete-bin-line"></i>Delete this role</button>
            </form>
        </div>

        <div class="col-xl-5">
            <x-cb.card title="People with this role" icon="ri-team-line" :count="$members->count()" :flush="true">
                @forelse($members as $a)
                    <div class="d-flex justify-content-between align-items-center px-4 py-2 border-bottom {{ $a->isCurrent() ? '' : 'opacity-50' }}">
                        <div>
                            <div class="fw-semibold">{{ $a->user->name }}</div>
                            <div class="small text-muted">{{ $a->program?->name ?? 'All programmes' }}@if($a->period()) · {{ $a->period() }}@endif</div>
                        </div>
                        @can('users.manage')
                        <form method="POST" action="{{ route('assignments.destroy', $a) }}" onsubmit="return confirm('Take this role away from {{ addslashes($a->user->name) }}?')">@csrf @method('DELETE')
                            <button class="action-btn btn-more" title="Remove"><i class="ri-close-line"></i></button>
                        </form>
                        @endcan
                    </div>
                @empty
                    <div class="empty-state"><i class="ri-user-unfollow-line"></i><h6>Nobody yet</h6><p>Give this role to someone below.</p></div>
                @endforelse
            </x-cb.card>

            @can('users.manage')
            <x-cb.card title="Give this role" icon="ri-user-add-line">
                <form method="POST" id="giveForm" data-action="{{ route('people.assign', '__ID__') }}">@csrf
                    <input type="hidden" name="role_id" value="{{ $role->id }}">
                    <div class="mb-3"><label class="form-label">Person</label>
                        <select class="form-select" id="givePerson" required>
                            <option value="">Choose…</option>
                            @foreach($people as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->email }})</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-3"><label class="form-label">For</label>
                        <select name="program_id" class="form-select"><option value="">All programmes</option>@foreach($programs as $pr)<option value="{{ $pr->id }}">{{ $pr->name }}</option>@endforeach</select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6"><label class="form-label">From</label><input type="date" name="starts_at" class="form-control"></div>
                        <div class="col-6"><label class="form-label">Until</label><input type="date" name="ends_at" class="form-control"></div>
                    </div>
                    <button class="btn btn-primary w-100">Give role</button>
                </form>
            </x-cb.card>
            @endcan
        </div>
    </div>

</div></div></div>
@endsection

@push('scripts')
@include('roles.partials.picker-js')
<script>
(function () {
    var f = document.getElementById('giveForm');
    if (!f) return;
    f.addEventListener('submit', function (e) {
        var id = document.getElementById('givePerson').value;
        if (!id) { e.preventDefault(); return; }
        f.action = f.dataset.action.replace('__ID__', id);
    });
})();
</script>
@endpush
