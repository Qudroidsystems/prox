<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One computer using a licence. */
class Activation extends Model
{
    protected $fillable = ['license_id', 'machine', 'machine_name', 'platform', 'app_version', 'last_seen_at', 'deactivated_at'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime', 'deactivated_at' => 'datetime'];
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    public function platformLabel(): string
    {
        return match ($this->platform) {
            'macos' => 'Mac',
            'windows' => 'Windows',
            default => ucfirst((string) $this->platform),
        };
    }
}
