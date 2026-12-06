<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activation;
use App\Models\License;
use App\Models\Release;
use App\Models\Trial;
use App\Support\Licensing;
use App\Support\Signer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * What SOLEDAYO Xpro asks this site: start the free trial, activate a licence key on this computer,
 * free the computer's place, check in now and then, and whether a newer version is out.
 * Every answer about a licence or trial carries a signed token the app keeps and checks offline.
 */
class LicenseApiController extends Controller
{
    private function fail(int $status, string $code, string $message): never
    {
        abort(response()->json(['error' => $code, 'message' => $message], $status));
    }

    private function machine(Request $r): array
    {
        return $r->validate([
            'machine' => 'required|string|min:16|max:128|regex:/^[A-Za-z0-9_-]+$/',
            'platform' => 'nullable|string|max:20',
            'version' => 'nullable|string|max:20',
        ]);
    }

    private function ready(): void
    {
        if (! Signer::enabled()) {
            $this->fail(503, 'not_ready', 'The licence server is not set up yet. Try again later.');
        }
    }

    /** Starts this computer's trial, or returns the one it already has (reinstalling does not restart it). */
    public function trial(Request $r): JsonResponse
    {
        $this->ready();
        $d = $this->machine($r) + $r->validate(['email' => 'nullable|email|max:190']);
        $t = Trial::firstOrCreate(['machine' => $d['machine']], [
            'started_at' => now(),
            'expires_at' => now()->addDays(config('xpro.trial_days')),
            'platform' => $d['platform'] ?? null,
            'app_version' => $d['version'] ?? null,
            'email' => $d['email'] ?? null,
        ]);
        $t->update(['last_seen_at' => now(), 'app_version' => $d['version'] ?? $t->app_version]);
        return response()->json([
            'kind' => 'trial',
            'expires_at' => $t->expires_at->timestamp,
            'days_left' => max(0, (int) ceil(now()->diffInSeconds($t->expires_at, false) / 86400)),
            'token' => Licensing::trialToken($t),
        ]);
    }

    private function license(Request $r): License
    {
        $key = Licensing::normalise((string) $r->validate(['key' => 'required|string|max:40'])['key']);
        $l = License::with('customer')->where('key', $key)->first();
        if (! $l) {
            $this->fail(404, 'unknown_key', 'That licence key is not right. Check it against your email or your account on the website.');
        }
        return $l;
    }

    public function activate(Request $r): JsonResponse
    {
        $this->ready();
        $d = $this->machine($r) + $r->validate(['name' => 'nullable|string|max:120']);
        $l = $this->license($r);
        if (! $l->isActive()) {
            $this->fail(403, 'license_' . $l->status, 'This licence is no longer active. Contact support if you think this is a mistake.');
        }
        $a = $l->activations()->where('machine', $d['machine'])->whereNull('deactivated_at')->first();
        if (! $a) {
            if ($l->inUse()->count() >= $l->seats) {
                $this->fail(409, 'seats_full', "All {$l->seats} computers of this licence are in use. Remove one in your account on the website (or deactivate it in Xpro on that computer), then try again.");
            }
            $a = $l->activations()->create(['machine' => $d['machine']]);
        }
        $a->update([
            'machine_name' => $d['name'] ?? $a->machine_name,
            'platform' => $d['platform'] ?? $a->platform,
            'app_version' => $d['version'] ?? $a->app_version,
            'last_seen_at' => now(),
        ]);
        return response()->json($this->licensePayload($l, $a));
    }

    private function licensePayload(License $l, Activation $a): array
    {
        return [
            'kind' => 'license',
            'plan' => $l->plan,
            'plan_name' => $l->planName(),
            'licensee' => $l->customer->licensee(),
            'seats' => $l->seats,
            'in_use' => $l->inUse()->count(),
            'updates_until' => $l->updates_until?->toDateString(),
            'token' => Licensing::licenseToken($l, $a),
        ];
    }

    /** Frees this computer's place (moving to another computer). */
    public function deactivate(Request $r): JsonResponse
    {
        $d = $this->machine($r);
        $l = $this->license($r);
        $l->activations()->where('machine', $d['machine'])->whereNull('deactivated_at')->update(['deactivated_at' => now()]);
        return response()->json(['ok' => true]);
    }

    /** The app checks in: a fresh token, or "deactivated" when the place was freed or the licence ended. */
    public function check(Request $r): JsonResponse
    {
        $this->ready();
        $d = $this->machine($r);
        $l = $this->license($r);
        $a = $l->activations()->where('machine', $d['machine'])->whereNull('deactivated_at')->first();
        if (! $l->isActive() || ! $a) {
            return response()->json([
                'kind' => 'deactivated',
                'error' => 'deactivated',
                'message' => ! $l->isActive() ? 'This licence is no longer active.' : 'This computer was removed from the licence.',
            ], 410);
        }
        $a->update(['last_seen_at' => now(), 'app_version' => $d['version'] ?? $a->app_version, 'platform' => $d['platform'] ?? $a->platform]);
        return response()->json($this->licensePayload($l, $a));
    }

    public function latest(Request $r): JsonResponse
    {
        $platform = $r->query('platform', 'macos');
        $rel = Release::newest($platform);
        return response()->json($rel ? ['version' => $rel->version, 'url' => $rel->url, 'notes' => $rel->notes] : ['version' => null]);
    }
}
