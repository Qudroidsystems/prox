<?php

namespace App\Models;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

/**
 * A church member with an account. What they may do comes from their role assignments:
 * a role for every programme or for one, optionally between two dates. A super admin may do everything.
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'department', 'phone', 'avatar', 'is_super', 'active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['active' => true, 'is_super' => false];

    private ?array $grantsCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_super' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(RoleAssignment::class)->with(['role', 'program']);
    }

    /** Assignments in force right now. */
    public function activeAssignments(): Collection
    {
        return $this->assignments()->current()->with('role.permissions')->get()
            ->sortBy(fn ($a) => $a->role->name)->values();
    }

    /**
     * What this person may do: [{program_id: null|int, permissions: [...]}].
     * null = every programme. A super admin gets ['*'].
     */
    public function grants(): array
    {
        return $this->grantsCache ??= $this->computeGrants();
    }

    /** Forget the remembered grants (after roles change). */
    public function forgetGrants(): static
    {
        $this->grantsCache = null;
        return $this;
    }

    private function computeGrants(): array
    {
        if ($this->is_super) {
            return [['program_id' => null, 'permissions' => ['*']]];
        }
        $by = [];
        foreach ($this->activeAssignments() as $a) {
            $key = $a->program_id === null ? 'all' : (string) $a->program_id;
            $perms = Permissions::clean($a->role->permissions->pluck('name')->all());
            $by[$key] = array_values(array_unique(array_merge($by[$key] ?? [], $perms)));
        }
        $out = [];
        foreach ($by as $key => $perms) {
            $out[] = ['program_id' => $key === 'all' ? null : (int) $key, 'permissions' => $perms];
        }
        return $out;
    }

    /** May they do this, in every programme or (if given) in this programme? */
    public function canProx(string $permission, ?int $programId = null): bool
    {
        if ($this->is_super) {
            return true;
        }
        foreach ($this->grants() as $g) {
            if (($g['program_id'] === null || $g['program_id'] === $programId) && in_array($permission, $g['permissions'], true)) {
                return true;
            }
        }
        return false;
    }

    /** Role names with their colours, for badges. */
    public function roleBadges(): array
    {
        if ($this->is_super) {
            return [['name' => 'Super Admin', 'color' => '#F59E0B']];
        }
        return $this->activeAssignments()
            ->map(fn ($a) => ['name' => $a->role->name . ($a->program ? ' · ' . $a->program->name : ''), 'color' => $a->role->color ?: '#4FC3F7'])
            ->all();
    }

    public function roleSummary(): string
    {
        if ($this->is_super) {
            return 'Super Admin';
        }
        $names = $this->activeAssignments()->map(fn ($a) => $a->role->name)->unique()->values();
        return $names->isEmpty() ? 'No role yet' : $names->take(2)->implode(', ') . ($names->count() > 2 ? ' +' . ($names->count() - 2) : '');
    }

    public function initials(): string
    {
        return collect(explode(' ', trim($this->name)))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('');
    }

    /** The shape the apps expect. */
    public function toApi(bool $withRoles = false): array
    {
        $out = [
            'id' => $this->id,
            'email' => $this->email,
            'name' => $this->name,
            'department' => $this->department ?? '',
            'phone' => $this->phone ?? '',
            'is_super' => (bool) $this->is_super,
            'active' => (bool) $this->active,
            'created_at' => $this->created_at?->timestamp,
            'last_login' => $this->last_login_at?->timestamp,
        ];
        if ($withRoles) {
            $out['roles'] = $this->assignments()->get()->sortBy(fn ($a) => $a->role->name)->map->toApi()->values()->all();
        }
        return $out;
    }

    /** Super admins still able to sign in, apart from this one. */
    public static function supersLeft(?int $except = null): int
    {
        return static::where('is_super', true)->where('active', true)->when($except, fn ($q) => $q->where('id', '<>', $except))->count();
    }
}
