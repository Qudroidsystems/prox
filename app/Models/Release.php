<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * A version of an app to download: one installer for one system and chip (this site's public/downloads or a file host).
 * arch: universal | arm64 (Apple silicon) | x64. channel: stable | beta.
 */
class Release extends Model
{
    public const PLATFORMS = ['macos' => 'Mac', 'windows' => 'Windows', 'linux' => 'Linux'];

    public const ARCHES = ['universal' => 'Universal', 'arm64' => 'Apple silicon / ARM', 'x64' => 'Intel / x64'];

    protected $fillable = ['product', 'platform', 'arch', 'channel', 'version', 'title', 'url', 'size', 'sha256', 'notes', 'mandatory', 'min_os', 'published'];

    protected function casts(): array
    {
        return ['published' => 'boolean', 'mandatory' => 'boolean', 'size' => 'integer', 'downloads' => 'integer'];
    }

    public function scopeLive(Builder $q, string $product = 'xpro', string $channel = 'stable'): Builder
    {
        return $q->where('product', $product)->where('published', true)
            ->whereIn('channel', $channel === 'beta' ? ['stable', 'beta'] : ['stable']);
    }

    /** The newest installer for a system (and chip: a universal build fits every chip). */
    public static function newest(string $platform, string $product = 'xpro', ?string $arch = null, string $channel = 'stable'): ?self
    {
        $list = static::live($product, $channel)->where('platform', $platform)
            ->when($arch && $arch !== 'universal', fn ($q) => $q->whereIn('arch', [$arch, 'universal']))
            ->get();
        return $list->sort(fn ($a, $b) => version_compare($b->version, $a->version) ?: $b->id <=> $a->id)->first();
    }

    /** Every installer of the newest version of each system, for the downloads page. */
    public static function current(string $product = 'xpro'): Collection
    {
        return static::live($product)->get()->groupBy('platform')->map(function ($list) {
            $top = $list->sort(fn ($a, $b) => version_compare($b->version, $a->version))->first()->version;
            return $list->where('version', $top)->sortBy(fn ($r) => array_search($r->arch, array_keys(self::ARCHES)))->values();
        });
    }

    /** The newest stable version number of a product ("3.5.0"), for the version badge. */
    public static function latestVersion(string $product = 'xpro'): ?string
    {
        return static::live($product)->pluck('version')->sort(fn ($a, $b) => version_compare($b, $a))->first();
    }

    /** One entry per version (newest first) with its notes, for the changelog and "What's new". */
    public static function changelog(string $product = 'xpro', int $limit = 50, string $channel = 'beta'): Collection
    {
        return static::live($product, $channel)->get()->groupBy('version')
            ->map(fn ($list, $version) => (object) [
                'version' => $version,
                'title' => $list->pluck('title')->filter()->first(),
                'notes' => $list->pluck('notes')->filter()->sortByDesc(fn ($n) => strlen($n))->first(),
                'channel' => $list->contains('channel', 'stable') ? 'stable' : 'beta',
                'date' => $list->min('created_at'),
                'platforms' => $list->pluck('platform')->unique()->values(),
            ])
            ->sort(fn ($a, $b) => version_compare($b->version, $a->version))->take($limit)->values();
    }

    /** "What's new" lines: each line of the notes that starts with "-" or "*" (or every line). */
    public static function noteLines(?string $notes): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $notes))));
        return array_map(fn ($l) => ltrim($l, "-*• \t"), $lines);
    }

    public function platformName(): string
    {
        return self::PLATFORMS[$this->platform] ?? ucfirst($this->platform);
    }

    public function archName(): string
    {
        return self::ARCHES[$this->arch] ?? $this->arch;
    }

    public function fileType(): string
    {
        $ext = strtolower(pathinfo(parse_url($this->url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
        return $ext !== '' ? ".$ext" : match ($this->platform) { 'macos' => '.dmg', 'windows' => '.exe', default => '' };
    }

    public function sizeLabel(): ?string
    {
        if (! $this->size) {
            return null;
        }
        return $this->size >= 1073741824 ? round($this->size / 1073741824, 1) . ' GB' : round($this->size / 1048576) . ' MB';
    }
}
