<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** People: accounts, switching them on and off, passwords, and the roles they hold (per programme, with dates). */
class PeopleController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $role = $request->query('role');
        $people = User::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")->orWhere('department', 'like', "%$q%")))
            ->when($role, fn ($w) => $w->whereHas('assignments', fn ($a) => $a->where('role_id', $role)))
            ->with(['assignments'])
            ->orderByDesc('is_super')->orderBy('name')
            ->paginate(25)->withQueryString();

        return view('people.index', [
            'pagetitle' => 'People',
            'people' => $people,
            'roles' => Role::orderBy('name')->get(),
            'programs' => Program::orderByDesc('active')->orderBy('name')->get(),
            'departments' => User::whereNotNull('department')->where('department', '<>', '')->distinct()->orderBy('department')->pluck('department'),
            'counts' => ['all' => User::count(), 'active' => User::where('active', true)->count(), 'off' => User::where('active', false)->count(), 'supers' => User::where('is_super', true)->count()],
            'q' => $q,
            'roleFilter' => $role,
        ]);
    }

    public function store(Request $request)
    {
        $me = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190|unique:users,email',
            'department' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:40',
            'password' => ['required', 'string', Password::min(8)],
            'is_super' => 'nullable|boolean',
            'role_id' => 'nullable|integer|exists:roles,id',
        ]);
        if (! empty($data['is_super']) && ! $me->is_super) {
            return back()->with('error', 'Only a super admin can make another super admin.');
        }
        $user = User::create([
            'name' => $data['name'],
            'email' => mb_strtolower(trim($data['email'])),
            'department' => $data['department'] ?? null,
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'is_super' => ! empty($data['is_super']),
            'active' => true,
        ]);
        if (! empty($data['role_id'])) {
            RoleAssignment::create(['user_id' => $user->id, 'role_id' => $data['role_id'], 'given_by' => $me->id]);
        }
        return back()->with('success', "{$user->name} can now sign in with {$user->email}.");
    }

    public function update(Request $request, User $person)
    {
        $me = $request->user();
        if ($person->is_super && ! $me->is_super) {
            return back()->with('error', 'Only a super admin can change a super admin.');
        }
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($person->id)],
            'department' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:40',
            'is_super' => 'nullable|boolean',
        ]);
        $super = ! empty($data['is_super']);
        if ($super !== $person->is_super) {
            if (! $me->is_super) {
                return back()->with('error', 'Only a super admin can make or remove a super admin.');
            }
            if (! $super && User::supersLeft($person->id) === 0) {
                return back()->with('error', 'This is the last super admin: make someone else super admin first.');
            }
        }
        $person->update(['name' => $data['name'], 'email' => mb_strtolower(trim($data['email'])), 'department' => $data['department'] ?? null,
            'phone' => $data['phone'] ?? null, 'is_super' => $me->is_super ? $super : $person->is_super]);
        return back()->with('success', 'Saved.');
    }

    public function toggle(Request $request, User $person)
    {
        $me = $request->user();
        if ($person->id === $me->id) {
            return back()->with('error', 'You cannot switch off your own account.');
        }
        if ($person->is_super && ! $me->is_super) {
            return back()->with('error', 'Only a super admin can change a super admin.');
        }
        if ($person->active && $person->is_super && User::supersLeft($person->id) === 0) {
            return back()->with('error', 'This is the last super admin: make someone else super admin first.');
        }
        $person->update(['active' => ! $person->active]);
        if (! $person->active) {
            $person->tokens()->delete();
        }
        return back()->with('success', $person->active ? "{$person->name} can sign in again." : "{$person->name} is switched off and signed out everywhere.");
    }

    public function password(Request $request, User $person)
    {
        if ($person->is_super && ! $request->user()->is_super) {
            return back()->with('error', "Only a super admin can reset a super admin's password.");
        }
        $data = $request->validate(['password' => ['required', 'string', Password::min(8)]]);
        $person->update(['password' => $data['password']]);
        $person->tokens()->delete();
        return back()->with('success', "New password set for {$person->name}. They are signed out on their devices.");
    }

    public function destroy(Request $request, User $person)
    {
        $me = $request->user();
        if ($person->id === $me->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        if ($person->is_super && (! $me->is_super || User::supersLeft($person->id) === 0)) {
            return back()->with('error', $me->is_super ? 'This is the last super admin.' : 'Only a super admin can delete a super admin.');
        }
        $person->tokens()->delete();
        $person->delete();
        return back()->with('success', 'Account deleted.');
    }

    public function assign(Request $request, User $person)
    {
        $data = $request->validate([
            'role_id' => 'required|integer|exists:roles,id',
            'program_id' => 'nullable|integer|exists:programs,id',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ]);
        RoleAssignment::create([
            'user_id' => $person->id,
            'role_id' => $data['role_id'],
            'program_id' => $data['program_id'] ?? null,
            'starts_at' => ! empty($data['starts_at']) ? Carbon::parse($data['starts_at'])->startOfDay() : null,
            'ends_at' => ! empty($data['ends_at']) ? Carbon::parse($data['ends_at'])->endOfDay() : null,
            'given_by' => $request->user()->id,
        ]);
        return back()->with('success', "Role given to {$person->name}.");
    }

    public function unassign(RoleAssignment $assignment)
    {
        $name = $assignment->user->name;
        $assignment->delete();
        return back()->with('success', "Role removed from {$name}.");
    }
}
