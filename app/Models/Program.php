<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A service or event: Sunday Service, Youth Service, Crusade… Roles can be given for one programme only. */
class Program extends Model
{
    protected $fillable = ['name', 'description', 'active'];

    protected $casts = ['active' => 'boolean'];

    public function assignments()
    {
        return $this->hasMany(RoleAssignment::class);
    }

    public function toApi(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'description' => $this->description ?? '', 'active' => (bool) $this->active];
    }
}
