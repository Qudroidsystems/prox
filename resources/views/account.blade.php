@extends('layouts.master')
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">

    <x-cb.hero title="My Account" icon="ri-user-settings-line" :subtitle="$me->email">
        <x-slot:pills>
            @foreach($me->roleBadges() as $r)<span class="cb-meta-pill"><i class="ri-shield-user-line"></i>{{ $r['name'] }}</span>@endforeach
        </x-slot:pills>
    </x-cb.hero>

    @include('layouts.inc.flash')

    <div class="row g-4">
        <div class="col-xl-6">
            <form method="POST" action="{{ route('account.update') }}" enctype="multipart/form-data">@csrf @method('PUT')
                <x-cb.card title="My details" icon="ri-id-card-line">
                    <div class="mb-3"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name', $me->name) }}" required maxlength="120"></div>
                    <div class="mb-3"><label class="form-label">Email</label><input name="email" type="email" class="form-control" value="{{ old('email', $me->email) }}" required maxlength="190"></div>
                    <div class="mb-3"><label class="form-label">Phone</label><input name="phone" class="form-control" value="{{ old('phone', $me->phone) }}" maxlength="40"></div>
                    <div class="mb-3"><label class="form-label">Photo</label><input type="file" name="avatar" class="form-control" accept="image/*"></div>
                    <button class="btn btn-primary"><i class="ri-save-line me-1"></i>Save</button>
                </x-cb.card>
            </form>

            <form method="POST" action="{{ route('account.password') }}">@csrf @method('PUT')
                <x-cb.card title="Change my password" icon="ri-key-2-line">
                    <div class="mb-3"><label class="form-label">Current password</label><input name="current" type="password" class="form-control" required autocomplete="current-password"></div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6"><label class="form-label">New password</label><input name="password" type="password" class="form-control" required minlength="8" autocomplete="new-password"></div>
                        <div class="col-sm-6"><label class="form-label">New password again</label><input name="password_confirmation" type="password" class="form-control" required minlength="8" autocomplete="new-password"></div>
                    </div>
                    <p class="small text-muted">Your apps (Xpro, Connect) will ask you to sign in again.</p>
                    <button class="btn btn-primary">Change password</button>
                </x-cb.card>
            </form>
        </div>

        <div class="col-xl-6">
            <x-cb.card title="My roles" icon="ri-shield-user-line" :count="$assignments->count()" :flush="true">
                @forelse($assignments as $a)
                    <div class="d-flex justify-content-between align-items-center px-4 py-2 border-bottom {{ $a->isCurrent() ? '' : 'opacity-50' }}">
                        <span class="status-pill" style="background:{{ $a->role->color }}22;color:{{ $a->role->color }}">{{ $a->role->name }}</span>
                        <span class="small text-muted">{{ $a->program?->name ?? 'All programmes' }}@if($a->period()) · {{ $a->period() }}@endif</span>
                    </div>
                @empty
                    <div class="empty-state"><i class="ri-shield-line"></i><h6>{{ $me->is_super ? 'Super admin' : 'No role yet' }}</h6><p>{{ $me->is_super ? 'You can do everything.' : 'Ask the administrator to give you a role.' }}</p></div>
                @endforelse
            </x-cb.card>

            <x-cb.card title="Signed-in devices" icon="ri-device-line" :count="$devices->count()" :flush="true">
                @forelse($devices as $d)
                    <div class="d-flex justify-content-between align-items-center px-4 py-2 border-bottom">
                        <div><i class="ri-macbook-line me-1 text-muted"></i>{{ $d->name }}<div class="small text-muted">signed in {{ $d->created_at->diffForHumans() }} · last used {{ $d->last_used_at?->diffForHumans() ?? 'never' }}</div></div>
                        <form method="POST" action="{{ route('account.device', $d->id) }}">@csrf @method('DELETE')<button class="action-btn btn-danger-soft">Sign out</button></form>
                    </div>
                @empty
                    <div class="empty-state"><i class="ri-smartphone-line"></i><h6>No apps signed in</h6><p>Sign in from SOLEDAYO Xpro to see it here.</p></div>
                @endforelse
            </x-cb.card>
        </div>
    </div>

</div></div></div>
@endsection
