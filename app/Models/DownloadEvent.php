<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One download from the website (the visitor is a hash that changes daily, so no one can be followed). */
class DownloadEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['release_id', 'product', 'platform', 'arch', 'visitor', 'country'];
}
