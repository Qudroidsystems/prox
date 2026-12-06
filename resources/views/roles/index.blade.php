@extends('layouts.master')
@section('content')
@include('roles.partials.style')
<style>
    .rol-card-top { background: linear-gradient(135deg, #0f172a 0%, var(--role-color, #312e81) 160%); }
    .role-swatch { box-shadow: 0 0 0 2px transparent; transition: box-shadow .15s; }
    .role-color:checked + .role-swatch { box-shadow: 0 0 0 2px #fff, 0 0 0 4px #334155; }
</style>
<div class="main-content"><div class="page-content"><div class="container-fluid">

    <x-cb.hero title="Roles" icon="ri-shield-user-line"
               subtitle="Give roles any name: “Projection Team”, “Youth Media”, “Choir Lead”. Tick what each may do. People can hold a role for every programme or for one.">
        <x-slot:pills>
            <span class="cb-meta-pill"><i class="ri-shield-line"></i>{{ $roles->count() }} roles</span>
            <span class="cb-meta-pill"><i class="ri-lock-2-line"></i>{{ collect($catalog)->flatten()->count() }} permissions</span>
        </x-slot:pills>
        <x-slot:actions>
            <button class="cb-hero-btn" data-bs-toggle="modal" data-bs-target="#newRole"><i class="ri-add-line"></i>New role</button>
            <a class="cb-hero-btn" href="{{ route('permissions.index') }}"><i class="ri-lock-2-line"></i>Permissions</a>
        </x-slot:actions>
    </x-cb.hero>

    @include('layouts.inc.flash')

    @if($roles->isEmpty())
        <x-cb.card><div class="empty-state"><i class="ri-shield-line"></i><h6>No roles yet</h6><p>Create the first one.</p></div></x-cb.card>
    @else
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xxl-4 g-3">
        @foreach($roles as $role)
        <div class="col">
            <div class="rol-card h-100" style="--role-color: {{ $role->color }}">
                <div class="rol-card-top">
                    <div class="d-flex align-items-start justify-content-between">
                        <div class="rol-card-icon" style="background: {{ $role->color }}55"><i class="ri-shield-user-line"></i></div>
                        <div class="dropdown rol-dropdown">
                            <button class="btn dropdown-toggle" type="button" data-bs-toggle="dropdown"><i class="ri-more-2-fill"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('roles.show', $role) }}"><i class="ri-edit-line text-primary"></i> Open and edit</a></li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <form method="POST" action="{{ route('roles.destroy', $role) }}" onsubmit="return confirm('Delete the role {{ addslashes($role->name) }}? People lose it.')">
                                        @csrf @method('DELETE')
                                        <button class="dropdown-item text-danger" type="submit"><i class="ri-delete-bin-line"></i> Delete role</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div class="rol-card-name mt-1">{{ $role->name }}</div>
                    <div class="rol-card-count"><strong>{{ $role->members_count }}</strong> {{ $role->members_count === 1 ? 'person' : 'people' }}</div>
                </div>
                <div class="rol-card-body">
                    @if($role->description)<p class="small text-muted mb-2">{{ $role->description }}</p>@endif
                    @php $perms = $role->permissions->pluck('name'); $all = \App\Support\Permissions::all(); @endphp
                    @forelse($perms->take(5) as $perm)
                        <span class="rol-perm-tag" title="{{ $all[$perm] ?? '' }}"><i class="ri-check-line"></i>{{ $perm }}</span>
                    @empty
                        <span class="small text-muted">No permissions ticked</span>
                    @endforelse
                    @if($perms->count() > 5)<a class="rol-perm-more" href="{{ route('roles.show', $role) }}">+{{ $perms->count() - 5 }} more</a>@endif
                </div>
                <div class="rol-card-footer">
                    <span class="small text-muted">{{ $perms->count() }} of {{ count($all) }} permissions</span>
                    <a href="{{ route('roles.show', $role) }}" class="action-btn btn-open">Open</a>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

</div></div></div>

<div class="modal fade" id="newRole" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" method="POST" action="{{ route('roles.store') }}">@csrf
        <div class="modal-header"><h5 class="modal-title"><i class="ri-shield-user-line me-1"></i>New role</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="row g-3 mb-3">
                <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" required maxlength="80" placeholder="Projection Team"></div>
                <div class="col-md-6"><label class="form-label">Colour</label>@include('roles.partials.color-picker', ['color' => '#4FC3F7'])</div>
                <div class="col-12"><label class="form-label">What it is for <span class="small text-muted">(optional)</span></label><input name="description" class="form-control" maxlength="255"></div>
            </div>
            @include('roles.partials.permission-picker', ['has' => [], 'idPrefix' => 'new'])
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create role</button></div>
    </form></div>
</div>
@endsection

@push('scripts')
@include('roles.partials.picker-js')
@endpush
