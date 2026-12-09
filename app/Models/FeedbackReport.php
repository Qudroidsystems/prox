<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A crash, bug report, idea or thanks sent from inside an app. */
class FeedbackReport extends Model
{
    public const UPDATED_AT = null;

    public const KINDS = ['crash' => 'Crash', 'bug' => 'Bug', 'idea' => 'Idea', 'praise' => 'Thanks'];

    protected $fillable = ['product', 'kind', 'version', 'platform', 'os_version', 'machine', 'email', 'message', 'stack', 'signature', 'meta', 'status'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }
}
