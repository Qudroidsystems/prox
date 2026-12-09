@extends('layouts.master')
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">

    <x-cb.hero title="People" icon="ri-team-line"
               subtitle="Everyone who signs in to SoleXpro or the Connect app. Give each person roles: for every programme or just one, and for a time if you like.">
        <x-slot:pills>
            <span class="cb-meta-pill"><i class="ri-user-line"></i>{{ $counts['all'] }} people</span>
            <span class="cb-meta-pill"><i class="ri-checkbox-circle-line"></i>{{ $counts['active'] }} can sign in</span>
            @if($counts['off'])<span class="cb-meta-pill"><i class="ri-forbid-line"></i>{{ $counts['off'] }} switched off</span>@endif
            <span class="cb-meta-pill"><i class="ri-shield-star-line"></i>{{ $counts['supers'] }} super admin{{ $counts['supers'] === 1 ? '' : 's' }}</span>
        </x-slot:pills>
        <x-slot:actions>
            <button class="cb-hero-btn" data-bs-toggle="modal" data-bs-target="#addPerson"><i class="ri-user-add-line"></i>Add a person</button>
        </x-slot:actions>
    </x-cb.hero>

    @include('layouts.inc.flash')

    <x-cb.card title="Accounts" icon="ri-contacts-book-2-line" :count="$people->total()" :flush="true">
        <form class="cb-toolbar" method="GET">
            <div class="cb-search"><i class="ri-search-line"></i><input name="q" value="{{ $q }}" placeholder="Search name, email or department"></div>
            <select name="role" class="cb-select" onchange="this.form.submit()">
                <option value="">All roles</option>
                @foreach($roles as $r)<option value="{{ $r->id }}" @selected($roleFilter == $r->id)>{{ $r->name }}</option>@endforeach
            </select>
            @if($q || $roleFilter)<a href="{{ route('people.index') }}" class="term-chip">Clear</a>@endif
        </form>

        @if($people->isEmpty())
            <div class="empty-state"><i class="ri-user-search-line"></i><h6>Nobody found</h6><p>Try another search, or add a person.</p></div>
        @else
        <div class="table-responsive">
        <table class="cb-table stack">
            <thead><tr><th>Person</th><th>Roles</th><th>Last signed in</th><th></th></tr></thead>
            <tbody>
            @foreach($people as $p)
                <tr class="{{ $p->active ? '' : 'opacity-50' }}">
                    <td data-label="Person">
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar-xs flex-shrink-0"><span class="avatar-title rounded-circle bg-primary-subtle text-primary fw-semibold">{{ $p->initials() }}</span></span>
                            <div>
                                <span class="subject-name">{{ $p->name }}</span>
                                @if($p->is_super)<span class="status-pill st-warning ms-1"><i class="ri-shield-star-line"></i>Super admin</span>@endif
                                @unless($p->active)<span class="status-pill st-danger ms-1">Switched off</span>@endunless
                                <div class="small text-muted">{{ $p->email }}@if($p->department) · {{ $p->department }}@endif</div>
                            </div>
                        </div>
                    </td>
                    <td data-label="Roles">
                        <div class="d-flex flex-wrap gap-1 align-items-center">
                        @foreach($p->assignments->sortBy(fn ($a) => $a->role->name) as $a)
                            <form method="POST" action="{{ route('assignments.destroy', $a) }}" class="d-inline" onsubmit="return confirm('Take the role {{ addslashes($a->role->name) }} away from {{ addslashes($p->name) }}?')">
                                @csrf @method('DELETE')
                                <span class="status-pill {{ $a->isCurrent() ? '' : 'opacity-50' }}" style="background:{{ $a->role->color }}22;color:{{ $a->role->color }}"
                                      title="{{ $a->isCurrent() ? '' : 'Not in force now. ' }}{{ $a->period() }}">
                                    {{ $a->role->name }} · {{ $a->program?->name ?? 'All programmes' }}@if($a->period()) · {{ $a->period() }}@endif
                                    <button class="btn btn-link p-0 ms-1 lh-1" style="color:inherit" title="Remove"><i class="ri-close-line"></i></button>
                                </span>
                            </form>
                        @endforeach
                        <button class="term-chip" data-bs-toggle="modal" data-bs-target="#giveRole" data-person="{{ json_encode(['id' => $p->id, 'name' => $p->name]) }}"><i class="ri-add-line"></i> Give a role</button>
                        </div>
                    </td>
                    <td data-label="Last signed in" class="small text-muted">{{ $p->last_login_at?->diffForHumans() ?? 'never' }}</td>
                    <td class="text-end">
                        <div class="dropdown">
                            <button class="action-btn btn-more" data-bs-toggle="dropdown"><i class="ri-more-2-fill"></i></button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#editPerson"
                                       data-person="{{ json_encode(['id' => $p->id, 'name' => $p->name, 'email' => $p->email, 'department' => $p->department, 'phone' => $p->phone, 'is_super' => $p->is_super]) }}"><i class="ri-pencil-line me-2"></i>Edit details</a></li>
                                <li><a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#setPassword" data-person="{{ json_encode(['id' => $p->id, 'name' => $p->name]) }}"><i class="ri-key-2-line me-2"></i>Set a new password</a></li>
                                @if($p->id !== auth()->id())
                                <li>
                                    <form method="POST" action="{{ route('people.toggle', $p) }}">@csrf
                                        <button class="dropdown-item"><i class="{{ $p->active ? 'ri-forbid-line' : 'ri-checkbox-circle-line' }} me-2"></i>{{ $p->active ? 'Switch account off' : 'Switch account on' }}</button>
                                    </form>
                                </li>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form method="POST" action="{{ route('people.destroy', $p) }}" onsubmit="return confirm('Delete {{ addslashes($p->name) }}\'s account? This cannot be undone.')">@csrf @method('DELETE')
                                        <button class="dropdown-item text-danger"><i class="ri-delete-bin-line me-2"></i>Delete account</button>
                                    </form>
                                </li>
                                @endif
                            </ul>
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        <div class="p-3">{{ $people->links() }}</div>
        @endif
    </x-cb.card>

</div></div></div>

{{-- Add a person --}}
<div class="modal fade" id="addPerson" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" action="{{ route('people.store') }}">@csrf
        <div class="modal-header"><h5 class="modal-title"><i class="ri-user-add-line me-1"></i>Add a person</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" required maxlength="120"></div>
            <div class="mb-3"><label class="form-label">Email <span class="small text-muted">(they sign in with it)</span></label><input name="email" type="email" class="form-control" required maxlength="190"></div>
            <div class="row g-3 mb-3">
                <div class="col-sm-6"><label class="form-label">Department</label><input name="department" class="form-control" list="departments" placeholder="Media, Choir, Ushering…" maxlength="80"></div>
                <div class="col-sm-6"><label class="form-label">Phone</label><input name="phone" class="form-control" maxlength="40"></div>
            </div>
            <div class="mb-3"><label class="form-label">First password <span class="small text-muted">(at least 8 characters)</span></label><input name="password" class="form-control" required minlength="8" autocomplete="new-password"></div>
            <div class="mb-3"><label class="form-label">Role</label>
                <select name="role_id" class="form-select"><option value="">Give a role later</option>@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }} (all programmes)</option>@endforeach</select>
            </div>
            @if(auth()->user()->is_super)
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_super" value="1" id="addSuper"><label class="form-check-label" for="addSuper">Super admin (can do everything)</label></div>
            @endif
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Add</button></div>
    </form></div>
</div>
<datalist id="departments">@foreach($departments as $d)<option value="{{ $d }}">@endforeach</datalist>

{{-- Edit details --}}
<div class="modal fade" id="editPerson" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" data-action="{{ route('people.update', '__ID__') }}">@csrf @method('PUT')
        <div class="modal-header"><h5 class="modal-title">Edit <span data-fill="name"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" required maxlength="120"></div>
            <div class="mb-3"><label class="form-label">Email</label><input name="email" type="email" class="form-control" required maxlength="190"></div>
            <div class="row g-3 mb-3">
                <div class="col-sm-6"><label class="form-label">Department</label><input name="department" class="form-control" list="departments" maxlength="80"></div>
                <div class="col-sm-6"><label class="form-label">Phone</label><input name="phone" class="form-control" maxlength="40"></div>
            </div>
            @if(auth()->user()->is_super)
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_super" value="1" id="editSuper"><label class="form-check-label" for="editSuper">Super admin (can do everything)</label></div>
            @endif
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
    </form></div>
</div>

{{-- New password --}}
<div class="modal fade" id="setPassword" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" data-action="{{ route('people.password', '__ID__') }}">@csrf @method('PUT')
        <div class="modal-header"><h5 class="modal-title">New password for <span data-fill="name"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <input name="password" class="form-control" required minlength="8" placeholder="At least 8 characters" autocomplete="new-password">
            <p class="small text-muted mt-2 mb-0">They are signed out on their devices and sign in again with the new password.</p>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Set password</button></div>
    </form></div>
</div>

{{-- Give a role --}}
<div class="modal fade" id="giveRole" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" data-action="{{ route('people.assign', '__ID__') }}">@csrf
        <div class="modal-header"><h5 class="modal-title">Give <span data-fill="name"></span> a role</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Role</label>
                <select name="role_id" class="form-select" required>@foreach($roles as $r)<option value="{{ $r->id }}">{{ $r->name }}</option>@endforeach</select>
            </div>
            <div class="mb-3"><label class="form-label">For</label>
                <select name="program_id" class="form-select">
                    <option value="">All programmes</option>
                    @foreach($programs as $pr)<option value="{{ $pr->id }}">{{ $pr->name }}{{ $pr->active ? '' : ' (not running)' }}</option>@endforeach
                </select>
            </div>
            <div class="row g-3">
                <div class="col-sm-6"><label class="form-label">From <span class="small text-muted">(empty = now)</span></label><input type="date" name="starts_at" class="form-control"></div>
                <div class="col-sm-6"><label class="form-label">Until <span class="small text-muted">(empty = no end)</span></label><input type="date" name="ends_at" class="form-control"></div>
            </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Give role</button></div>
    </form></div>
</div>
@endsection

@push('scripts')
<script>
// One modal per action, filled from the row that opened it.
['editPerson', 'setPassword', 'giveRole'].forEach(function (id) {
    var modal = document.getElementById(id);
    modal.addEventListener('show.bs.modal', function (e) {
        var p = JSON.parse(e.relatedTarget.getAttribute('data-person'));
        var form = modal.querySelector('form');
        form.action = form.dataset.action.replace('__ID__', p.id);
        modal.querySelectorAll('[data-fill]').forEach(function (el) { el.textContent = p[el.dataset.fill]; });
        ['name', 'email', 'department', 'phone'].forEach(function (k) {
            var input = form.querySelector('input[name="' + k + '"]');
            if (input && k in p) input.value = p[k] || '';
        });
        var sup = form.querySelector('input[name="is_super"]');
        if (sup) sup.checked = !!p.is_super;
    });
});
if (location.hash === '#add') new bootstrap.Modal(document.getElementById('addPerson')).show();
</script>
@endpush
