<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Guide;
use App\Models\LibraryItem;
use App\Models\Release;
use App\Models\Ticket;
use App\Support\Licensing;
use App\Support\SiteStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** The public pages of the SoleXpro website. */
class SiteController extends Controller
{
    /** What every page about a product needs: its downloads, newest version and recent changes. */
    private function product(string $product): array
    {
        return [
            'builds' => Release::current($product),
            'version' => Release::latestVersion($product),
            'changes' => Release::changelog($product, 6, 'stable'),
        ];
    }

    public function home()
    {
        return view('site.home', $this->product('xpro') + [
            'stats' => SiteStats::public(),
            'plans' => Licensing::plans('xpro'),
        ]);
    }

    public function pricing()
    {
        return view('site.pricing', $this->product('xpro') + ['plans' => Licensing::plans('xpro')]);
    }

    /** Every installer of every app, newest first, with the older versions folded away. */
    public function downloads()
    {
        $products = [];
        foreach (array_keys(config('xpro.products')) as $p) {
            $products[$p] = $this->product($p) + [
                'older' => Release::live($p)->orderByDesc('id')->get()
                    ->reject(fn ($r) => $r->version === Release::latestVersion($p))->take(30),
                'beta' => Release::where('product', $p)->where('published', true)->where('channel', 'beta')->orderByDesc('id')->get()
                    ->filter(fn ($r) => version_compare($r->version, Release::latestVersion($p) ?? '0') > 0)->values(),
            ];
        }
        return view('site.downloads', ['products' => $products]);
    }

    public function changelog(Request $r)
    {
        $product = array_key_exists((string) $r->query('app'), config('xpro.products')) ? (string) $r->query('app') : 'xpro';
        return view('site.changelog', ['product' => $product, 'entries' => Release::changelog($product, 100)]);
    }

    /** Song packs, Bibles, themes and media (free ones download here; licensed ones inside the app). */
    public function library(Request $r)
    {
        $kind = array_key_exists((string) $r->query('kind'), LibraryItem::KINDS) ? (string) $r->query('kind') : null;
        $live = LibraryItem::where('published', true);
        return view('site.library', [
            'items' => (clone $live)->when($kind, fn ($q) => $q->where('kind', $kind))->orderBy('kind')->orderBy('title')->get(),
            'counts' => (clone $live)->selectRaw('kind, count(*) as n')->groupBy('kind')->pluck('n', 'kind'),
            'kind' => $kind,
        ]);
    }

    public function timer()
    {
        return view('site.timer', $this->product('timer') + ['plans' => Licensing::plans('timer')]);
    }

    public function help(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $guides = Guide::where('published', true)
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('summary', 'like', "%$q%")->orWhere('body', 'like', "%$q%")))
            ->orderBy('position')->orderBy('title')->get();
        return view('site.help', ['groups' => $guides->groupBy('category'), 'q' => $q, 'count' => $guides->count()]);
    }

    public function guide(Guide $guide)
    {
        abort_unless($guide->published, 404);
        $guide->increment('views');
        return view('site.guide', [
            'guide' => $guide,
            'related' => Guide::where('published', true)->where('category', $guide->category)->whereKeyNot($guide->id)->orderBy('position')->limit(6)->get(),
        ]);
    }

    public function contact()
    {
        return view('site.contact', ['me' => auth('customer')->user()]);
    }

    public function sendContact(Request $r)
    {
        // A hidden field people never fill in: robots that do are quietly thanked and ignored.
        if (filled($r->input('website'))) {
            return redirect()->route('contact')->with('notice', 'Thank you. We will answer by email soon.');
        }
        $d = $r->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'church' => 'nullable|string|max:160',
            'topic' => 'required|in:' . implode(',', array_keys(Ticket::TOPICS)),
            'subject' => 'required|string|max:190',
            'message' => 'required|string|min:10|max:5000',
        ]);
        $t = Ticket::create($d + ['customer_id' => auth('customer')->id()]);
        if ($to = config('xpro.support_email')) {
            try {
                Mail::raw("{$t->name} <{$t->email}>" . ($t->church ? " · {$t->church}" : '') . "\n{$t->topicName()}\n\n{$t->message}\n\nAnswer it in the console: " . route('tickets.show', $t),
                    fn ($m) => $m->to($to)->replyTo($t->email, $t->name)->subject("[SoleXpro #{$t->id}] {$t->subject}"));
            } catch (Throwable $e) {
                report($e);
            }
        }
        return redirect()->route('contact')->with('notice', "Thank you. Your message is number {$t->id}; we will answer at {$t->email}.");
    }

    /** /download/mac (or /download/mac/arm64) and /soledayo-x/download/…: the newest installer, counted. */
    public function download(Request $r, string $platform, ?string $arch = null, string $product = 'xpro')
    {
        $os = $platform === 'mac' ? 'macos' : $platform;
        $rel = Release::newest($os, $product, $arch);
        if (! $rel) {
            return redirect()->route($product === 'timer' ? 'timer' : 'downloads')->with('notice', 'That download is not ready yet. Please check back soon.');
        }
        try {
            SiteStats::countDownload($rel, $product, $os, $arch ?? $rel->arch, $r->ip(), $r->header('CF-IPCountry'));
        } catch (Throwable $e) {
            report($e);
        }
        return redirect()->away($rel->url);
    }

    public function downloadTimer(Request $r, string $platform, ?string $arch = null)
    {
        return $this->download($r, $platform, $arch, 'timer');
    }
}
