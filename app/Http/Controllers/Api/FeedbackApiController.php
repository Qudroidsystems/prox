<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FeedbackReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/feedback: the apps send a crash (with its stack), a bug report, an idea or thanks.
 * No sign-in needed (a crash can happen before it); the same crash from many computers is grouped by its signature.
 */
class FeedbackApiController extends Controller
{
    public function store(Request $r): JsonResponse
    {
        $d = $r->validate([
            'kind' => 'required|in:' . implode(',', array_keys(FeedbackReport::KINDS)),
            'product' => 'nullable|in:' . implode(',', array_keys(config('xpro.products'))),
            'version' => 'nullable|string|max:20',
            'platform' => 'nullable|string|max:20',
            'os_version' => 'nullable|string|max:60',
            'machine' => 'nullable|string|max:128|regex:/^[A-Za-z0-9_-]+$/',
            'email' => 'nullable|email|max:190',
            'message' => 'nullable|string|max:2000',
            'stack' => 'nullable|string|max:20000',
            'meta' => 'nullable|array|max:30',
        ]);
        if ($d['kind'] !== 'crash' && blank($d['message'] ?? null)) {
            return response()->json(['error' => 'invalid', 'message' => 'Write a few words about it.'], 422);
        }
        $signature = null;
        if (! empty($d['stack'])) {
            // The first lines of the stack without numbers and addresses: the same fault gives the same signature.
            $top = implode("\n", array_slice(array_filter(array_map('trim', preg_split('/\R/', $d['stack']))), 0, 4));
            $signature = substr(hash('sha256', ($d['product'] ?? 'xpro') . '|' . preg_replace('/0x[0-9a-f]+|\d+/i', '#', $top)), 0, 32);
        }
        $report = FeedbackReport::create($d + ['product' => $d['product'] ?? 'xpro', 'signature' => $signature]);
        return response()->json([
            'ok' => true,
            'id' => $report->id,
            'message' => $d['kind'] === 'crash' ? 'Thank you. The report was sent to the SoleXpro team.' : 'Thank you! The SoleXpro team reads every message.',
        ], 201);
    }
}
