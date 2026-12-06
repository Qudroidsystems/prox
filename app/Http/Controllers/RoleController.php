<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\Role;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Roles with any name, a colour, and the permissions ticked for them. */
class RoleController extends Controller
{
    public function index()
    {
        return view('roles.index', [
            'pagetitle' => 'Roles',
            'roles' => Role::with('permissions')->withCount(['assignments as members_count' => fn ($q) => $q->select(\Illuminate\Support\Facades\DB::raw('count(distinct user_id)'))])->orderBy('name')->get(),
            'catalog' => config('prox.permissions'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $role = Role::create(['name' => $data['name'], 'description' => $data['description'] ?? null, 'color' => $data['color'], 'guard_name' => 'web']);
        $role->syncPermissions(Permissions::clean($data['permissions'] ?? []));
        return redirect()->route('roles.show', $role)->with('success', "Role “{$role->name}” created.");
    }

    public function show(Role $role)
    {
        $members = $role->assignments()->with(['user', 'program'])->get()->sortBy(fn ($a) => $a->user->name);
        return view('roles.show', [
            'pagetitle' => $role->name,
            'role' => $role->load('permissions'),
            'catalog' => config('prox.permissions'),
            'has' => $role->permissions->pluck('name')->all(),
            'members' => $members,
            'people' => User::where('active', true)->orderBy('name')->get(['id', 'name', 'email']),
            'programs' => Program::where('active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        $data = $this->validated($request, $role);
        $role->update(['name' => $data['name'], 'description' => $data['description'] ?? null, 'color' => $data['color']]);
        $role->syncPermissions(Permissions::clean($data['permissions'] ?? []));
        return back()->with('success', 'Role saved. People with this role get the change the next time their app checks in.');
    }

    public function destroy(Role $role)
    {
        $name = $role->name;
        $role->delete();
        return redirect()->route('roles.index')->with('success', "Role “{$name}” deleted.");
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:9',
            'permissions' => 'nullable|array',
        ]);
        $data['color'] = preg_match('/^#[0-9a-fA-F]{6}$/', $data['color'] ?? '') ? strtoupper($data['color']) : '#4FC3F7';
        return $data;
    }
}
