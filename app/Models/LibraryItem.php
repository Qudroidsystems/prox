<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Something the apps can download from this site: a song pack, a Bible translation, a theme, media or a service template. */
class LibraryItem extends Model
{
    public const KINDS = ['songs' => 'Song pack', 'bible' => 'Bible translation', 'theme' => 'Theme', 'media' => 'Backgrounds and media', 'template' => 'Service template'];

    protected $fillable = ['kind', 'product', 'slug', 'title', 'description', 'language', 'version', 'file_path', 'url', 'file_name', 'size', 'sha256', 'item_count', 'access', 'min_app', 'published'];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'size' => 'integer', 'item_count' => 'integer', 'downloads' => 'integer'];
    }

    protected static function booted(): void
    {
        static::saving(function (LibraryItem $i) {
            if (! $i->slug) {
                $base = Str::slug($i->title) ?: 'item';
                $slug = $base;
                for ($n = 2; static::where('slug', $slug)->whereKeyNot($i->id)->exists(); $n++) {
                    $slug = "$base-$n";
                }
                $i->slug = $slug;
            }
        });
    }

    public function kindName(): string
    {
        return self::KINDS[$this->kind] ?? ucfirst($this->kind);
    }

    public function isFree(): bool
    {
        return $this->access === 'free';
    }

    public function sizeLabel(): ?string
    {
        if (! $this->size) {
            return null;
        }
        return $this->size >= 1048576 ? round($this->size / 1048576, 1) . ' MB' : max(1, round($this->size / 1024)) . ' KB';
    }

    /** What the apps see in the list. */
    public function toApi(): array
    {
        return [
            'slug' => $this->slug,
            'kind' => $this->kind,
            'kind_name' => $this->kindName(),
            'title' => $this->title,
            'description' => $this->description,
            'language' => $this->language,
            'version' => $this->version,
            'items' => $this->item_count,
            'size' => $this->size,
            'sha256' => $this->sha256,
            'file_name' => $this->file_name,
            'access' => $this->access,
            'min_app' => $this->min_app,
            'updated_at' => $this->updated_at?->timestamp,
            'download' => url("/api/v1/library/{$this->slug}/download"),
        ];
    }
}
