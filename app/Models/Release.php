<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A version of the app to download (installer anywhere: this site's public/downloads or a file host). */
class Release extends Model
{
    protected $fillable = ['platform', 'version', 'url', 'notes', 'published'];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }

    public static function newest(string $platform): ?self
    {
        return static::where('platform', $platform)->where('published', true)->orderByDesc('id')->first();
    }
}
