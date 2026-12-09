@extends('layouts.master')
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">

    <x-cb.hero title="Programmes" icon="ri-calendar-event-line"
               subtitle="Services and events. A role can be given for one programme only, for example the Youth Service media team. SoleXpro operators choose the programme they are running.">
        <x-slot:actions>
            <button class="cb-hero-btn" data-bs-toggle="modal" data-bs-target="#programModal" data-program='{"id":null,"name":"","description":"","active":true}'><i class="ri-add-line"></i>New programme</button>
        </x-slot:actions>
    </x-cb.hero>

    @include('layouts.inc.flash')

    <x-cb.card title="Programmes" icon="ri-calendar-2-line" :count="$programs->count()" :flush="true">
        @if($programs->isEmpty())
            <div class="empty-state"><i class="ri-calendar-line"></i><h6>No programmes yet</h6><p>Add Sunday Service, Youth Service, Midweek Service, Crusade…</p></div>
        @else
        <table class="cb-table stack">
            <thead><tr><th>Programme</th><th>People with roles in it</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach($programs as $p)
                <tr class="{{ $p->active ? '' : 'opacity-50' }}">
                    <td data-label="Programme"><span class="subject-name">{{ $p->name }}</span>@if($p->description)<div class="small text-muted">{{ $p->description }}</div>@endif</td>
                    <td data-label="People">{{ $p->people_count }}</td>
                    <td data-label="Status"><span class="status-pill {{ $p->active ? 'st-success' : 'st-muted' }}">{{ $p->active ? 'Running' : 'Not running' }}</span></td>
                    <td class="text-end text-nowrap">
                        <button class="action-btn btn-open" data-bs-toggle="modal" data-bs-target="#programModal" data-program="{{ json_encode($p->toApi()) }}"><i class="ri-pencil-line"></i>Edit</button>
                        <form method="POST" action="{{ route('programs.destroy', $p) }}" class="d-inline" onsubmit="return confirm('Delete {{ addslashes($p->name) }}? Roles given for it are removed.')">@csrf @method('DELETE')
                            <button class="action-btn btn-danger-soft"><i class="ri-delete-bin-line"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </x-cb.card>

</div></div></div>

<div class="modal fade" id="programModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="POST" data-create="{{ route('programs.store') }}" data-update="{{ route('programs.update', '__ID__') }}">@csrf
        <input type="hidden" name="_method" value="POST">
        <div class="modal-header"><h5 class="modal-title">Programme</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" required maxlength="120" placeholder="Sunday Service"></div>
            <div class="mb-3"><label class="form-label">Notes <span class="small text-muted">(optional)</span></label><input name="description" class="form-control" maxlength="255"></div>
            <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="active" value="1" id="progActive"><label class="form-check-label" for="progActive">Running (shown in SoleXpro)</label></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div>
    </form></div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('programModal').addEventListener('show.bs.modal', function (e) {
    var p = JSON.parse(e.relatedTarget.getAttribute('data-program'));
    var f = this.querySelector('form');
    f.action = p.id ? f.dataset.update.replace('__ID__', p.id) : f.dataset.create;
    f.querySelector('[name=_method]').value = p.id ? 'PUT' : 'POST';
    f.querySelector('[name=name]').value = p.name;
    f.querySelector('[name=description]').value = p.description || '';
    f.querySelector('[name=active]').checked = !!p.active;
    f.querySelector('[name=active]').closest('.form-check').style.display = p.id ? '' : 'none';
    this.querySelector('.modal-title').textContent = p.id ? 'Edit programme' : 'New programme';
});
</script>
@endpush
