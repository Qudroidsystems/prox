<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A help guide on the website (/help), written in Markdown in the console. */
class Guide extends Model
{
    protected $fillable = ['slug', 'title', 'category', 'product', 'summary', 'body', 'video_url', 'position', 'published'];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'position' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (Guide $g) {
            if (! $g->slug) {
                $base = Str::slug($g->title) ?: 'guide';
                $slug = $base;
                for ($i = 2; static::where('slug', $slug)->whereKeyNot($g->id)->exists(); $i++) {
                    $slug = "$base-$i";
                }
                $g->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** The body as safe HTML (raw HTML in the Markdown is escaped). */
    public function html(): string
    {
        return Str::markdown($this->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }

    /** A YouTube link as an embed address, when it is one. */
    public function embedUrl(): ?string
    {
        if ($this->video_url && preg_match('~(?:youtu\.be/|v=|embed/)([A-Za-z0-9_-]{11})~', $this->video_url, $m)) {
            return "https://www.youtube-nocookie.com/embed/{$m[1]}";
        }
        return null;
    }
}
