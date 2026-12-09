<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One AI request from an app (for the daily limit and the Insights page). */
class AiUsage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'feature', 'input_tokens', 'output_tokens', 'ok'];

    protected function casts(): array
    {
        return ['ok' => 'boolean'];
    }
}
