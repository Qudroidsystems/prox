<?php

namespace App\Support;

use App\Models\Activation;
use App\Models\DownloadEvent;
use App\Models\License;
use App\Models\Release;
use App\Models\SiteVisit;
use App\Models\Trial;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The numbers on the website ("downloads", "computers running SoleXpro"…), read from this site's own records and
 * cached for ten minutes. A number that cannot be read is null, and the page shows a dash instead of a guess.
 */
class SiteStats
{
    public static function public(): array
    {
        return Cache::remember('site.stats', 600, function () {
            $safe = function (callable $f) {
                try {
                    return $f();
                } catch (Throwable) {
                    return null;
                }
            };
            return [
                'downloads' => $safe(fn () => (int) Release::sum('downloads')),
                'computers' => $safe(fn () => Activation::whereNull('deactivated_at')->where('last_seen_at', '>=', now()->subDays(60))->count()
                    + Trial::where('last_seen_at', '>=', now()->subDays(30))->count()),
                'churches' => $safe(fn () => License::where('status', 'active')->distinct('customer_id')->count('customer_id')),
                'visitors' => $safe(fn () => (int) SiteVisit::where('day', '>=', now()->subDays(30)->toDateString())->sum('visitors')),
            ];
        });
    }

    /** A daily hash for a visitor: lets a day's visitors be counted once, without keeping who they are. */
    public static function visitor(?string $ip): string
    {
        return hash('sha256', ($ip ?? '') . '|' . now()->toDateString() . '|' . config('app.key'));
    }

    /** Counts a page view (and a new visitor once a day per page). */
    public static function countVisit(string $path, ?string $ip): void
    {
        $path = mb_substr('/' . ltrim($path, '/'), 0, 120);
        $day = now()->toDateString();
        $new = Cache::add('visit.' . md5(self::visitor($ip) . $path), 1, now()->endOfDay());
        $row = SiteVisit::firstOrCreate(['day' => $day, 'path' => $path], ['views' => 0, 'visitors' => 0]);
        SiteVisit::whereKey($row->id)->update([
            'views' => DB::raw('views + 1'),
            'visitors' => DB::raw('visitors + ' . ($new ? 1 : 0)),
        ]);
    }

    /** Records a download from the website and adds it to the version's count. */
    public static function countDownload(?Release $rel, string $product, string $platform, ?string $arch, ?string $ip, ?string $country = null): void
    {
        DownloadEvent::create([
            'release_id' => $rel?->id,
            'product' => $product,
            'platform' => $platform,
            'arch' => $arch,
            'visitor' => self::visitor($ip),
            'country' => $country ? strtoupper(substr($country, 0, 2)) : null,
        ]);
        $rel?->increment('downloads');
        Cache::forget('site.stats');
    }
}
