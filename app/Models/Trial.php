<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A computer's free trial: one per computer, so reinstalling does not start it again. */
class Trial extends Model
{
    protected $fillable = ['product', 'machine', 'platform', 'app_version', 'email', 'started_at', 'expires_at', 'last_seen_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'expires_at' => 'datetime', 'last_seen_at' => 'datetime'];
    }
}
