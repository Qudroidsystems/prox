@extends('layouts.master')
@section('content')
<div class="main-content"><div class="page-content"><div class="container-fluid">

    <x-cb.hero title="Permissions" icon="ri-lock-2-line"
               subtitle="Everything a role can be allowed to do. The list comes with the apps, so it changes when the apps learn something new. Tick them for a role on the Roles page."
               :back="route('roles.index')" back-label="Roles" />

    <div class="row g-4">
        @foreach($catalog as $group => $items)
            <div class="col-xl-6">
                <x-cb.card :title="$group" icon="ri-folder-shield-2-line" :count="count($items)" :flush="true">
                    <table class="cb-table stack">
                        <thead><tr><th>Permission</th><th>Allows</th><th>Roles that have it</th></tr></thead>
                        <tbody>
                        @foreach($items as $key => $label)
                            <tr>
                                <td data-label="Permission"><code>{{ $key }}</code></td>
                                <td data-label="Allows">{{ $label }}</td>
                                <td data-label="Roles">
                                    @forelse($holders[$key] ?? [] as $r)
                                        <a href="{{ route('roles.show', $r) }}" class="status-pill text-decoration-none mb-1" style="background:{{ $r->color }}22;color:{{ $r->color }}">{{ $r->name }}</a>
                                    @empty
                                        <span class="small text-muted">only the super admin</span>
                                    @endforelse
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </x-cb.card>
            </div>
        @endforeach
    </div>

</div></div></div>
@endsection
