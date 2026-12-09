<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activation;
use App\Models\License;
use App\Models\LibraryItem;
use App\Models\Release;
use App\Support\Licensing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * What the apps ask about new versions and the content library (https://<site>/api/v1/...):
 *  - updates:  is there a newer version for this computer, must it be installed, is it covered by the licence's updates?
 *  - library:  song packs, Bibles, themes and media to download from inside the app
 */
class UpdatesApiController extends Controller
{
    private function fail(int $status, string $code, string $message): never
    {
        abort(response()->json(['error' => $code, 'message' => $message], $status));
    }

    private function product(Request $r): string
    {
        $p = (string) $r->query('product', 'xpro');
        return array_key_exists($p, config('xpro.products')) ? $p : 'xpro';
    }

    /**
     * GET /api/v1/updates?product=xpro&platform=macos&arch=arm64&version=3.4.0&channel=stable[&key=XPRO-…]
     * Answers whether a newer version is out, with the notes of every version since the one installed.
     */
    public function updates(Request $r): JsonResponse
    {
        $d = $r->validate([
            'platform' => 'required|in:' . implode(',', array_keys(Release::PLATFORMS)),
            'arch' => 'nullable|in:' . implode(',', array_keys(Release::ARCHES)),
            'version' => ['required', 'string', 'max:20', 'regex:/^\d+\.\d+\.\d+/'],
            'channel' => 'nullable|in:stable,beta',
            'key' => 'nullable|string|max:40',
        ]);
        $product = $this->product($r);
        $channel = $d['channel'] ?? 'stable';
        $current = $d['version'];
        $newest = Release::newest($d['platform'], $product, $d['arch'] ?? null, $channel);
        if (! $newest || version_compare($newest->version, $current, '<=')) {
            return response()->json(['update_available' => false, 'current' => $current, 'latest' => $newest?->version]);
        }

        // Every version between the installed one and the newest: their notes, and whether any must be installed.
        $between = Release::live($product, $channel)->where('platform', $d['platform'])->get()
            ->filter(fn ($rel) => version_compare($rel->version, $current, '>') && version_compare($rel->version, $newest->version, '<='))
            ->unique('version')->sort(fn ($a, $b) => version_compare($b->version, $a->version))->values();

        $covered = null;
        if (! empty($d['key'])) {
            $l = License::where('key', Licensing::normalise($d['key'], $product))->where('product', $product)->first();
            $covered = $l && $l->isActive() && (! $l->updates_until || $l->updates_until->endOfDay()->gte($newest->created_at));
        }

        return response()->json([
            'update_available' => true,
            'current' => $current,
            'version' => $newest->version,
            'channel' => $newest->channel,
            'title' => $newest->title,
            'notes' => $between->map(fn ($rel) => ['version' => $rel->version, 'title' => $rel->title, 'changes' => Release::noteLines($rel->notes)])->values(),
            'mandatory' => $between->contains('mandatory', true),
            'url' => $newest->url,
            'size' => $newest->size,
            'sha256' => $newest->sha256,
            'min_os' => $newest->min_os,
            'released_at' => $newest->created_at->timestamp,
            // null: no key was sent. false: the licence's year of updates ended before this version.
            'covered' => $covered,
            'renew_url' => $covered === false ? route('buy', Licensing::renewalPlan($product)) : null,
        ]);
    }

    /** GET /api/v1/library?product=xpro&kind=songs&q=yoruba : what can be downloaded into the app. */
    public function library(Request $r): JsonResponse
    {
        $d = $r->validate(['kind' => 'nullable|in:' . implode(',', array_keys(LibraryItem::KINDS)), 'q' => 'nullable|string|max:80', 'since' => 'nullable|integer']);
        $items = LibraryItem::where('published', true)->where('product', $this->product($r))
            ->when($d['kind'] ?? null, fn ($q, $k) => $q->where('kind', $k))
            ->when($d['q'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('description', 'like', "%$s%")->orWhere('language', 'like', "%$s%")))
            ->when($d['since'] ?? null, fn ($q, $t) => $q->where('updated_at', '>', date('Y-m-d H:i:s', (int) $t)))
            ->orderBy('kind')->orderBy('title')->get();
        return response()->json(['items' => $items->map->toApi()->values(), 'kinds' => LibraryItem::KINDS]);
    }

    /**
     * GET /api/v1/library/{slug}/download[?key=…&machine=…] : the file. A licensed item needs a key that is active on
     * this computer (the same key and machine the app already sends when it checks in).
     */
    public function download(Request $r, string $slug)
    {
        $item = LibraryItem::where('slug', $slug)->where('published', true)->first() ?? $this->fail(404, 'not_found', 'That item is no longer in the library.');
        if (! $item->isFree()) {
            $d = $r->validate(['key' => 'nullable|string|max:40', 'machine' => 'nullable|string|max:128']);
            if (empty($d['key']) || empty($d['machine'])) {
                $this->fail(402, 'licence_needed', 'This needs an active SoleXpro licence. Activate one in the app, then try again.');
            }
            $l = License::where('key', Licensing::normalise($d['key'], $item->product))->first();
            $ok = $l && $l->isActive() && $l->product === $item->product
                && Activation::where('license_id', $l->id)->where('machine', $d['machine'])->whereNull('deactivated_at')->exists();
            if (! $ok) {
                $this->fail(403, 'licence_needed', 'This computer has no active licence for this download.');
            }
        }
        $item->increment('downloads');
        if ($item->file_path && Storage::disk('local')->exists($item->file_path)) {
            return Storage::disk('local')->download($item->file_path, $item->file_name ?: basename($item->file_path));
        }
        if ($item->url) {
            return redirect()->away($item->url);
        }
        $this->fail(404, 'not_found', 'The file for this item is missing on the server.');
    }
}
