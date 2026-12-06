<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A role given to someone: for every programme (program_id null) or one, optionally between two dates. */
class RoleAssignment extends Model
{
    protected $fillable = ['user_id', 'role_id', 'program_id', 'starts_at', 'ends_at', 'given_by'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** In force now. */
    public function scopeCurrent(Builder $q): Builder
    {
        $now = now();
        return $q->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', $now));
    }

    public function isCurrent(): bool
    {
        return (! $this->starts_at || $this->starts_at->isPast()) && (! $this->ends_at || $this->ends_at->isFuture());
    }

    public function period(): string
    {
        if (! $this->starts_at && ! $this->ends_at) {
            return '';
        }
        return ($this->starts_at?->format('j M Y') ?? 'now') . ' – ' . ($this->ends_at?->format('j M Y') ?? 'no end');
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'role_id' => $this->role_id,
            'role_name' => $this->role?->name,
            'color' => $this->role?->color ?: '#4FC3F7',
            'program_id' => $this->program_id,
            'program_name' => $this->program?->name,
            'starts_at' => $this->starts_at?->timestamp,
            'ends_at' => $this->ends_at?->timestamp,
        ];
    }
}
