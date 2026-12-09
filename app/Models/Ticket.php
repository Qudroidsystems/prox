<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A message from the website's contact page, answered from the console. */
class Ticket extends Model
{
    public const TOPICS = ['question' => 'A question', 'sales' => 'Buying or licences', 'bug' => 'Something is not working', 'feature' => 'An idea for SoleXpro', 'other' => 'Something else'];

    protected $fillable = ['customer_id', 'name', 'email', 'church', 'topic', 'subject', 'message', 'status', 'reply', 'replied_at', 'replied_by'];

    protected function casts(): array
    {
        return ['replied_at' => 'datetime'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function topicName(): string
    {
        return self::TOPICS[$this->topic] ?? $this->topic;
    }
}
