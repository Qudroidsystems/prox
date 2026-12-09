<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A song title from the SoleXpro library, so the choir can pick it in Connect. */
class ConnectSong extends Model
{
    public $timestamps = false;

    protected $fillable = ['title', 'credit', 'parts'];
}
