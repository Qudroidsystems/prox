<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Activation;
use App\Models\AiUsage;
use App\Models\AuditLog;
use App\Models\DownloadEvent;
use App\Models\FeedbackReport;
use App\Models\Guide;
use App\Models\LibraryItem;
use App\Models\Order;
use App\Models\SiteVisit;
use App\Models\Trial;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** The numbers: downloads, visits, computers in use, trials becoming sales, AI use and crash reports (permission insights.view). */
class InsightsController extends Controller
{
    /** [date => n] for each of the last $days days (0 where nothing happened). */
    private static function daily($rows, int $days): array
    {
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $out[$d] = (int) ($rows[$d] ?? 0);
        }
        return $out;
    }

    public function index(Request $r)
    {
        $days = in_array((int) $r->query('days'), [7, 30, 90], true) ? (int) $r->query('days') : 30;
        $from = now()->subDays($days - 1)->startOfDay();

        $downloads = DownloadEvent::where('created_at', '>=', $from)->get(['product', 'platform', 'arch', 'country', 'created_at']);
        $visits = SiteVisit::where('day', '>=', $from->toDateString())->get();
        $seen = Activation::whereNull('deactivated_at')->where('last_seen_at', '>=', now()->subDays(30))->get(['platform', 'app_version', 'license_id']);
        $trials = Trial::where('started_at', '>=', $from)->get(['machine', 'product']);
        $converted = $trials->isEmpty() ? 0 : Activation::whereIn('machine', $trials->pluck('machine'))->distinct('machine')->count('machine');
        $ai = AiUsage::where('created_at', '>=', $from)->get(['feature', 'ok', 'input_tokens', 'output_tokens']);

        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $months[now()->startOfMonth()->subMonths($i)->format('Y-m')] = ['NGN' => 0, 'USD' => 0, 'orders' => 0];
        }
        foreach (Order::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth()->subMonths(11))->get(['currency', 'amount', 'paid_at']) as $o) {
            $m = $o->paid_at->format('Y-m');
            if (isset($months[$m])) {
                $months[$m][$o->currency] += $o->amount / 100;
                $months[$m]['orders']++;
            }
        }

        return view('insights.index', [
            'days' => $days,
            'totals' => [
                'Downloads' => $downloads->count(),
                'Page views' => (int) $visits->sum('views'),
                'Visitors' => (int) $visits->sum('visitors'),
                'Trials started' => $trials->count(),
                'Trials that bought' => $trials->isEmpty() ? '—' : round($converted * 100 / $trials->count()) . '%',
                'Computers in use (30 days)' => $seen->count(),
                'AI requests' => $ai->count(),
                'Crash reports' => FeedbackReport::where('kind', 'crash')->where('created_at', '>=', $from)->count(),
            ],
            'downloadsDaily' => self::daily($downloads->groupBy(fn ($e) => Carbon::parse($e->created_at)->toDateString())->map->count(), $days),
            'visitsDaily' => self::daily($visits->groupBy(fn ($v) => $v->day->toDateString())->map(fn ($g) => $g->sum('views')), $days),
            'byPlatform' => $downloads->groupBy(fn ($e) => "{$e->product} · {$e->platform}" . ($e->arch ? " · {$e->arch}" : ''))->map->count()->sortDesc(),
            'byCountry' => $downloads->whereNotNull('country')->groupBy('country')->map->count()->sortDesc()->take(10),
            'topPages' => $visits->groupBy('path')->map(fn ($g) => $g->sum('views'))->sortDesc()->take(10),
            'versions' => $seen->groupBy(fn ($a) => ($a->platform ?: '?') . ' · ' . ($a->app_version ?: 'unknown'))->map->count()->sortDesc()->take(12),
            'months' => $months,
            'aiFeatures' => $ai->groupBy('feature')->map(fn ($g) => ['n' => $g->count(), 'failed' => $g->where('ok', false)->count(), 'tokens' => $g->sum('input_tokens') + $g->sum('output_tokens')])->sortByDesc('n'),
            'aiLimit' => (int) config('services.anthropic.daily_limit'),
            'aiToday' => AiUsage::where('created_at', '>=', now()->startOfDay())->count(),
            'crashes' => FeedbackReport::where('kind', 'crash')->where('status', '!=', 'fixed')->whereNotNull('signature')
                ->selectRaw('signature, count(*) as n, max(id) as last_id, max(version) as version, max(created_at) as last_at')
                ->groupBy('signature')->orderByDesc('n')->limit(10)->get()
                ->map(fn ($row) => (object) ['n' => $row->n, 'version' => $row->version, 'last_at' => $row->last_at, 'report' => FeedbackReport::find($row->last_id)]),
            'reports' => FeedbackReport::where('kind', '!=', 'crash')->where('status', 'new')->latest('id')->limit(20)->get(),
            'library' => LibraryItem::orderByDesc('downloads')->limit(5)->get(),
            'guides' => Guide::orderByDesc('views')->limit(5)->get(),
        ]);
    }

    /** Marks a report (and every crash with the same signature) seen or fixed. */
    public function report(Request $r, FeedbackReport $report)
    {
        $d = $r->validate(['status' => 'required|in:new,seen,fixed']);
        FeedbackReport::when($report->signature, fn ($q) => $q->where('signature', $report->signature), fn ($q) => $q->whereKey($report->id))->update(['status' => $d['status']]);
        Audit::log('report.' . $d['status'], $report);
        return back()->with('success', 'Report marked ' . $d['status'] . '.');
    }

    public function showReport(FeedbackReport $report)
    {
        return view('insights.report', [
            'report' => $report,
            'same' => $report->signature ? FeedbackReport::where('signature', $report->signature)->count() : 1,
            'versions' => $report->signature ? FeedbackReport::where('signature', $report->signature)->selectRaw('version, count(*) as n')->groupBy('version')->pluck('n', 'version') : collect(),
        ]);
    }

    /** Who changed what in the console (permission audit.view). */
    public function audit(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        return view('insights.audit', [
            'logs' => AuditLog::with('user')->when($q !== '', fn ($x) => $x->where('action', 'like', "%$q%")->orWhere('details', 'like', "%$q%"))->latest('id')->paginate(50)->withQueryString(),
            'q' => $q,
        ]);
    }
}
