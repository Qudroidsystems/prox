<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Models\Role as SpatieRole;

/** A role with any name the church chooses ("Projection Team", "Choir Member"…), a colour and its permissions. */
class Role extends SpatieRole
{
    public function assignments(): HasMany
    {
        return $this->hasMany(RoleAssignment::class);
    }

    public function membersCount(): int
    {
        return $this->assignments()->distinct('user_id')->count('user_id');
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description ?? '',
            'color' => $this->color ?: '#4FC3F7',
            'permissions' => \App\Support\Permissions::clean($this->permissions->pluck('name')->all()),
            'members' => $this->membersCount(),
        ];
    }
}
