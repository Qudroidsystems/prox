<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use App\Support\Church;
use App\Support\Installer;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * The API the SOLEDAYO apps use (Xpro on the laptops, Connect on phones): https://<site>/api/prox/...
 * Same addresses and answers as the first plain-PHP server, so the apps did not change.
 */
class ProxApiController extends Controller
{
    private function fail(int $status, string $code, string $message): never
    {
        abort(response()->json(['error' => $code, 'message' => $message], $status));
    }

    private function allow(Request $r, string $permission): User
    {
        $u = $r->user();
        if (! $u->canProx($permission)) {
            $this->fail(403, 'not_allowed', 'Your role does not allow this.');
        }
        return $u;
    }

    // ================================================================ server

    public function health(): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'app' => 'SOLEDAYO Xpro server',
            'version' => config('prox.version'),
            'installed' => Church::installed(),
            'church' => Church::name(),
            'time' => now()->timestamp,
        ]);
    }

    public function setup(Request $r): JsonResponse
    {
        if (Church::installed()) {
            $this->fail(409, 'installed', 'The server is already set up. Sign in with the super admin account.');
        }
        $data = $r->validate(Installer::rules());
        $user = Installer::install($data);
        return response()->json($this->session($user, 'Setup'), 201);
    }

    // ================================================================ signing in

    public function login(Request $r): JsonResponse
    {
        $data = $r->validate(['email' => 'required|string|max:190', 'password' => 'required|string', 'device' => 'nullable|string|max:120']);
        $email = mb_strtolower(trim($data['email']));
        $limits = config('prox.login_attempts');
        $keys = ['prox-login:e:' . $email => $limits['per_email'], 'prox-login:ip:' . $r->ip() => $limits['per_ip']];
        foreach ($keys as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                $this->fail(429, 'too_many_attempts', 'Too many wrong passwords. Wait 15 minutes and try again.');
            }
        }
        $user = User::where('email', $email)->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            foreach (array_keys($keys) as $key) {
                RateLimiter::hit($key, 15 * 60);
            }
            $this->fail(401, 'wrong_login', 'The email or password is not right.');
        }
        if (! $user->active) {
            $this->fail(403, 'disabled', 'This account has been switched off. Ask the administrator.');
        }
        RateLimiter::clear('prox-login:e:' . $email);
        return response()->json($this->session($user, $data['device'] ?? 'App'));
    }

    private function session(User $user, string $device): array
    {
        $token = $user->createToken(Str::limit($device ?: 'App', 120, ''))->plainTextToken;
        $user->forceFill(['last_login_at' => now()])->save();
        return ['token' => $token, 'me' => $this->mePayload($user)];
    }

    public function logout(Request $r): JsonResponse
    {
        $r->user()->currentAccessToken()?->delete();
        return response()->json(['ok' => true]);
    }

    public function me(Request $r): JsonResponse
    {
        return response()->json($this->mePayload($r->user()));
    }

    private function mePayload(User $u): array
    {
        $roles = $u->is_super ? [] : $u->activeAssignments()->map(fn ($a) => [
            'id' => $a->role_id,
            'name' => $a->role->name,
            'color' => $a->role->color ?: '#4FC3F7',
            'program_id' => $a->program_id,
            'program_name' => $a->program?->name,
            'starts_at' => $a->starts_at?->timestamp,
            'ends_at' => $a->ends_at?->timestamp,
        ])->all();
        return [
            'user' => $u->toApi(),
            'grants' => $u->grants(),
            'roles' => $roles,
            'church' => Church::name(),
            'server_time' => now()->timestamp,
        ];
    }

    public function changePassword(Request $r): JsonResponse
    {
        $u = $r->user();
        $data = $r->validate(['current' => 'required|string', 'password' => ['required', 'string', Password::min(8)]]);
        if (! Hash::check($data['current'], $u->password)) {
            $this->fail(403, 'wrong_password', 'The current password is not right.');
        }
        $u->update(['password' => $data['password']]);
        $u->tokens()->where('id', '<>', $u->currentAccessToken()->id)->delete(); // other devices sign in again
        return response()->json(['ok' => true]);
    }

    public function permissions(): JsonResponse
    {
        return response()->json(['groups' => Permissions::groups()]);
    }

    // ================================================================ people

    public function users(Request $r): JsonResponse
    {
        $this->allow($r, 'users.manage');
        return response()->json(['users' => User::orderBy('name')->get()->map->toApi(true)->values()]);
    }

    public function createUser(Request $r): JsonResponse
    {
        $by = $this->allow($r, 'users.manage');
        $data = $r->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'department' => 'nullable|string|max:80',
            'phone' => 'nullable|string|max:40',
            'password' => ['required', 'string', Password::min(8)],
            'is_super' => 'nullable|boolean',
        ]);
        if (! empty($data['is_super']) && ! $by->is_super) {
            $this->fail(403, 'not_allowed', 'Only a super admin can make another super admin.');
        }
        $data['email'] = mb_strtolower(trim($data['email']));
        if (User::where('email', $data['email'])->exists()) {
            $this->fail(409, 'exists', 'That email already has an account.');
        }
        $user = User::create([...$data, 'is_super' => ! empty($data['is_super']), 'active' => true]);
        return response()->json($user->toApi(true), 201);
    }

    public function updateUser(Request $r, User $user): JsonResponse
    {
        $by = $this->allow($r, 'users.manage');
        if ($user->is_super && ! $by->is_super) {
            $this->fail(403, 'not_allowed', 'Only a super admin can change a super admin.');
        }
        $data = $r->validate([
            'name' => 'sometimes|required|string|max:120',
            'email' => ['sometimes', 'required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'department' => 'sometimes|nullable|string|max:80',
            'phone' => 'sometimes|nullable|string|max:40',
            'active' => 'sometimes|boolean',
            'is_super' => 'sometimes|boolean',
        ]);
        if (array_key_exists('active', $data) && ! $data['active']) {
            if ($user->id === $by->id) {
                $this->fail(409, 'self', 'You cannot switch off your own account.');
            }
            if ($user->is_super && User::supersLeft($user->id) === 0) {
                $this->fail(409, 'last_super', 'This is the last super admin: make someone else super admin first.');
            }
        }
        if (array_key_exists('is_super', $data)) {
            if (! $by->is_super) {
                $this->fail(403, 'not_allowed', 'Only a super admin can make or remove a super admin.');
            }
            if (! $data['is_super'] && $user->is_super && User::supersLeft($user->id) === 0) {
                $this->fail(409, 'last_super', 'This is the last super admin: make someone else super admin first.');
            }
        }
        if (isset($data['email'])) {
            $data['email'] = mb_strtolower(trim($data['email']));
        }
        $user->update($data);
        if (array_key_exists('active', $data) && ! $data['active']) {
            $user->tokens()->delete(); // signs them out everywhere
        }
        return response()->json($user->fresh()->toApi(true));
    }

    public function deleteUser(Request $r, User $user): JsonResponse
    {
        $by = $this->allow($r, 'users.manage');
        if ($user->id === $by->id) {
            $this->fail(409, 'self', 'You cannot delete your own account.');
        }
        if ($user->is_super) {
            if (! $by->is_super) {
                $this->fail(403, 'not_allowed', 'Only a super admin can delete a super admin.');
            }
            if (User::supersLeft($user->id) === 0) {
                $this->fail(409, 'last_super', 'This is the last super admin.');
            }
        }
        $user->tokens()->delete();
        $user->delete();
        return response()->json(['ok' => true]);
    }

    public function resetPassword(Request $r, User $user): JsonResponse
    {
        $by = $this->allow($r, 'users.manage');
        if ($user->is_super && ! $by->is_super) {
            $this->fail(403, 'not_allowed', "Only a super admin can reset a super admin's password.");
        }
        $data = $r->validate(['password' => ['required', 'string', Password::min(8)]]);
        $user->update(['password' => $data['password']]);
        $user->tokens()->delete();
        return response()->json(['ok' => true]);
    }

    public function userRoles(Request $r, User $user): JsonResponse
    {
        $this->allow($r, 'users.manage');
        return response()->json(['roles' => $user->toApi(true)['roles']]);
    }

    public function assignRole(Request $r, User $user): JsonResponse
    {
        $by = $this->allow($r, 'users.manage');
        $data = $r->validate([
            'role_id' => 'required|integer|exists:roles,id',
            'program_id' => 'nullable|integer|exists:programs,id',
            'starts_at' => 'nullable|integer',
            'ends_at' => 'nullable|integer',
        ]);
        if (isset($data['starts_at'], $data['ends_at']) && $data['ends_at'] < $data['starts_at']) {
            $this->fail(422, 'bad_dates', 'The end date is before the start date.');
        }
        RoleAssignment::create([
            'user_id' => $user->id,
            'role_id' => $data['role_id'],
            'program_id' => $data['program_id'] ?? null,
            'starts_at' => isset($data['starts_at']) ? now()->setTimestamp($data['starts_at']) : null,
            'ends_at' => isset($data['ends_at']) ? now()->setTimestamp($data['ends_at']) : null,
            'given_by' => $by->id,
        ]);
        return response()->json(['roles' => $user->toApi(true)['roles']], 201);
    }

    public function removeAssignment(Request $r, RoleAssignment $assignment): JsonResponse
    {
        $this->allow($r, 'users.manage');
        $assignment->delete();
        return response()->json(['ok' => true]);
    }

    // ================================================================ roles

    public function roles(): JsonResponse
    {
        // Everyone signed in may see role names (chat, inbox).
        return response()->json(['roles' => Role::with('permissions')->orderBy('name')->get()->map->toApi()->values()]);
    }

    public function saveRole(Request $r, ?Role $role = null): JsonResponse
    {
        $this->allow($r, 'roles.manage');
        $creating = $role === null || ! $role->exists;
        $data = $r->validate([
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:80', Rule::unique('roles', 'name')->ignore($role?->id)],
            'description' => 'sometimes|nullable|string|max:255',
            'color' => 'sometimes|nullable|string|max:9',
            'permissions' => 'sometimes|array',
        ]);
        if (isset($data['color']) && ! preg_match('/^#[0-9a-fA-F]{6}$/', $data['color'])) {
            $data['color'] = '#4FC3F7';
        }
        $fields = collect($data)->only(['name', 'description', 'color'])->all();
        if ($creating) {
            $role = Role::create([...$fields, 'guard_name' => 'web']);
        } else {
            $role->update($fields);
        }
        if ($creating || array_key_exists('permissions', $data)) {
            $role->syncPermissions(Permissions::clean($data['permissions'] ?? []));
        }
        return response()->json($role->fresh('permissions')->toApi(), $creating ? 201 : 200);
    }

    public function deleteRole(Request $r, Role $role): JsonResponse
    {
        $this->allow($r, 'roles.manage');
        $role->delete();
        return response()->json(['ok' => true]);
    }

    // ================================================================ programmes

    public function programs(): JsonResponse
    {
        return response()->json(['programs' => Program::orderByDesc('active')->orderBy('name')->get()->map->toApi()->values()]);
    }

    public function saveProgram(Request $r, ?Program $program = null): JsonResponse
    {
        $this->allow($r, 'programs.manage');
        $creating = $program === null || ! $program->exists;
        $data = $r->validate([
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:120', Rule::unique('programs', 'name')->ignore($program?->id)],
            'description' => 'sometimes|nullable|string|max:255',
            'active' => 'sometimes|boolean',
        ]);
        $program = $creating ? Program::create($data + ['active' => true]) : tap($program)->update($data);
        return response()->json($program->fresh()->toApi(), $creating ? 201 : 200);
    }

    public function deleteProgram(Request $r, Program $program): JsonResponse
    {
        $this->allow($r, 'programs.manage');
        $program->delete();
        return response()->json(['ok' => true]);
    }
}
