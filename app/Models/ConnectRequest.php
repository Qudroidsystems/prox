<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A song or announcement sent to the media team from SOLEDAYO Connect. */
class ConnectRequest extends Model
{
    protected $fillable = ['user_id', 'kind', 'title', 'body', 'details', 'service_date', 'picture', 'status', 'reply', 'reviewed_by', 'reviewed_at'];

    protected function casts(): array
    {
        return ['details' => 'array', 'service_date' => 'date', 'reviewed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function toApi(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'title' => $this->title,
            'body' => $this->body ?? '',
            'details' => $this->details ?? (object) [],
            'service_date' => $this->service_date?->toDateString(),
            'has_picture' => (bool) $this->picture,
            'status' => $this->status,
            'reply' => $this->reply ?? '',
            'from' => ['id' => $this->user_id, 'name' => $this->user?->name ?? '', 'department' => $this->user?->department ?? ''],
            'reviewed_by' => $this->reviewer?->name,
            'created_at' => $this->created_at?->timestamp,
            'reviewed_at' => $this->reviewed_at?->timestamp,
        ];
    }
}
