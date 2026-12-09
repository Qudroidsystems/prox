<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Page views per day and page (counts only: nothing about the visitor is kept). */
class SiteVisit extends Model
{
    public $timestamps = false;

    protected $fillable = ['day', 'path', 'views', 'visitors'];

    protected function casts(): array
    {
        return ['day' => 'date'];
    }
}
