@extends('layouts.master')
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">

    <x-cb.hero :title="'Welcome, ' . \Illuminate\Support\Str::before($me->name, ' ')" icon="ri-church-line"
               :subtitle="\App\Support\Church::name() . ' · the SoleXpro church server: accounts, roles and programmes for the media team, choir, ushers and pastors.'">
        <x-slot:pills>
            @foreach($myRoles as $r)
                <span class="cb-meta-pill"><i class="ri-shield-user-line"></i>{{ $r['name'] }}</span>
            @endforeach
        </x-slot:pills>
        <x-slot:actions>
            @can('users.manage')<a class="cb-hero-btn" href="{{ route('people.index') }}#add"><i class="ri-user-add-line"></i>Add a person</a>@endcan
            @can('roles.manage')<a class="cb-hero-btn" href="{{ route('roles.index') }}"><i class="ri-shield-keyhole-line"></i>Roles</a>@endcan
        </x-slot:actions>
    </x-cb.hero>

    @include('layouts.inc.flash')

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl"><x-cb.stat label="People" :value="$stats['people']" icon="ri-team-line" accent="teal" :hint="$stats['active'] . ' can sign in'" /></div>
        <div class="col-6 col-xl"><x-cb.stat label="Roles" :value="$stats['roles']" icon="ri-shield-user-line" accent="violet" /></div>
        <div class="col-6 col-xl"><x-cb.stat label="Programmes running" :value="$stats['programs']" icon="ri-calendar-event-line" accent="sky" /></div>
        <div class="col-6 col-xl"><x-cb.stat label="Apps used today" :value="$stats['devices']" icon="ri-smartphone-line" accent="green" hint="SoleXpro laptops and phones" /></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <x-cb.card title="Signed in lately" icon="ri-login-circle-line" :flush="true">
                @if($signedIn->isEmpty())
                    <div class="empty-state"><i class="ri-user-smile-line"></i><h6>Nobody yet</h6><p>When people sign in to SoleXpro or the Connect app, they appear here.</p></div>
                @else
                <table class="cb-table stack">
                    <thead><tr><th>Name</th><th>Roles</th><th>Last signed in</th></tr></thead>
                    <tbody>
                    @foreach($signedIn as $u)
                        <tr>
                            <td data-label="Name"><span class="subject-name">{{ $u->name }}</span><div class="small text-muted">{{ $u->department }}</div></td>
                            <td data-label="Roles">
                                @foreach($u->roleBadges() as $r)
                                    <span class="status-pill" style="background:{{ $r['color'] }}22;color:{{ $r['color'] }}">{{ $r['name'] }}</span>
                                @endforeach
                            </td>
                            <td data-label="Last signed in">{{ $u->last_login_at?->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @endif
            </x-cb.card>

            @if($ending->isNotEmpty())
            <x-cb.card title="Roles ending in the next 2 weeks" icon="ri-timer-line" :count="$ending->count()" :flush="true">
                <table class="cb-table stack">
                    <thead><tr><th>Person</th><th>Role</th><th>Ends</th></tr></thead>
                    <tbody>
                    @foreach($ending as $a)
                        <tr>
                            <td data-label="Person">{{ $a->user->name }}</td>
                            <td data-label="Role"><span class="status-pill" style="background:{{ $a->role->color }}22;color:{{ $a->role->color }}">{{ $a->role->name }}</span>
                                <span class="small text-muted">{{ $a->program?->name ?? 'All programmes' }}</span></td>
                            <td data-label="Ends">{{ $a->ends_at->format('D j M') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </x-cb.card>
            @endif
        </div>

        <div class="col-lg-5">
            <x-cb.card title="Connect the apps" icon="ri-links-line">
                <p class="small text-muted mb-2">In <b>SoleXpro</b>, press <b>Church account</b> in the top bar and type this server address:</p>
                <div class="input-group mb-3">
                    <input class="form-control" id="serverAddress" value="{{ preg_replace('#^https?://#', '', url('/')) }}" readonly>
                    <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('serverAddress').value);this.innerHTML='<i class=\'ri-check-line\'></i> Copied'"><i class="ri-file-copy-line"></i> Copy</button>
                </div>
                <div class="cb-banner info mb-0"><i class="ri-information-line"></i><div>Each person signs in with their own email and password. What they can do in SoleXpro follows their roles on this server.</div></div>
            </x-cb.card>

            <x-cb.card title="My devices" icon="ri-device-line" :count="$myDevices->count()">
                @forelse($myDevices as $d)
                    <div class="d-flex justify-content-between align-items-center py-1">
                        <span><i class="ri-macbook-line me-1 text-muted"></i>{{ $d->name }}</span>
                        <span class="small text-muted">{{ $d->last_used_at?->diffForHumans() ?? 'not used yet' }}</span>
                    </div>
                @empty
                    <p class="small text-muted mb-0">You have not signed in from an app yet.</p>
                @endforelse
            </x-cb.card>

            @can('users.manage')
            <x-cb.card title="New accounts" icon="ri-user-add-line">
                @foreach($recent as $u)
                    <div class="d-flex justify-content-between py-1">
                        <span>{{ $u->name }} @unless($u->active)<span class="status-pill st-danger ms-1">off</span>@endunless</span>
                        <span class="small text-muted">{{ $u->created_at?->diffForHumans() }}</span>
                    </div>
                @endforeach
            </x-cb.card>
            @endcan
        </div>
    </div>

</div></div></div>
@endsection
