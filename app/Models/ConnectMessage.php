<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A line in the team chat (pastor, media team, departments; SoleXpro itself as "SoleXpro"). */
class ConnectMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'name', 'label', 'text', 'urgent'];

    protected function casts(): array
    {
        return ['urgent' => 'boolean'];
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'label' => $this->label ?? '',
            'text' => $this->text,
            'urgent' => $this->urgent,
            'at' => $this->created_at?->timestamp,
        ];
    }
}
