<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    protected $fillable = ['customer_id', 'product', 'key', 'plan', 'seats', 'status', 'updates_until', 'note'];

    protected function casts(): array
    {
        return ['updates_until' => 'date'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function activations(): HasMany
    {
        return $this->hasMany(Activation::class);
    }

    /** Computers using it now. */
    public function inUse(): HasMany
    {
        return $this->activations()->whereNull('deactivated_at');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function productName(): string
    {
        return \App\Support\Licensing::productName($this->product ?? 'xpro');
    }

    public function planName(): string
    {
        return config("xpro.plans.{$this->plan}.name", ucfirst($this->plan));
    }
}
