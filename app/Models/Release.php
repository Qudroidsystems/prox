<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A version of the app to download (installer anywhere: this site's public/downloads or a file host). */
class Release extends Model
{
    protected $fillable = ['product', 'platform', 'version', 'url', 'notes', 'published'];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }

    public static function newest(string $platform, string $product = 'xpro'): ?self
    {
        return static::where('product', $product)->where('platform', $platform)->where('published', true)->orderByDesc('id')->first();
    }
}
