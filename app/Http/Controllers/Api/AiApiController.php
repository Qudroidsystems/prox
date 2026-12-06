<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Claude;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * AI help for the media team, answered by Claude with the church's key (kept on this server):
 *  - passages: Bible passages that fit what the preacher is saying, or what the operator types
 *  - slides:   sermon notes turned into ready slides (points and scriptures)
 *  - summary:  a sermon's words (from the microphone) turned into a short summary for the church
 */
class AiApiController extends Controller
{
    private function fail(int $status, string $code, string $message): never
    {
        abort(response()->json(['error' => $code, 'message' => $message], $status));
    }

    private function allow(Request $r, string ...$permissions): void
    {
        foreach ($permissions as $p) {
            if ($r->user()->canProx($p)) {
                return;
            }
        }
        $this->fail(403, 'not_allowed', 'Your role does not allow this.');
    }

    private function ask(string $system, string $text, int $max = 2000): array
    {
        try {
            return Claude::json($system, $text, $max);
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'ai_off') {
                $this->fail(503, 'ai_off', 'The AI features are off: add ANTHROPIC_API_KEY to the server\'s .env.');
            }
            report($e);
            $this->fail(502, 'ai_failed', 'The AI did not answer. Try again in a moment.');
        }
    }

    /** Lists of strings / objects from the answer, cleaned and capped. */
    private static function strings($v, int $max, int $len = 300): array
    {
        return collect(is_array($v) ? $v : [])->filter(fn ($s) => is_string($s) && trim($s) !== '')
            ->map(fn ($s) => mb_substr(trim($s), 0, $len))->take($max)->values()->all();
    }

    public function status(): JsonResponse
    {
        return response()->json(['enabled' => Claude::enabled(), 'model' => Claude::enabled() ? config('services.anthropic.model') : null]);
    }

    public function passages(Request $r): JsonResponse
    {
        $this->allow($r, 'bible.show', 'live.control');
        $data = $r->validate(['text' => 'required|string|max:6000', 'mode' => 'nullable|in:preacher,operator', 'version' => 'nullable|string|max:20']);
        $mode = $data['mode'] ?? 'operator';
        $system = 'You help the media team of a Christian church find Bible passages during a service. '
            . ($mode === 'preacher'
                ? 'The text is what the preacher has just been saying. Suggest the passages the preacher is quoting, reading or most clearly referring to. '
                : 'The text is what the operator typed: a topic, a half-remembered verse, or a question. Suggest the passages that best match. ')
            . 'Give at most 5, best first. Use standard English book names and the form "Book chapter:verse" or "Book chapter:verse-verse" '
            . '(for example "John 3:16", "Romans 8:28-30", "1 Corinthians 13:4-7"). Never invent a reference; if unsure, give fewer. '
            . 'Shape: {"passages":[{"ref":"John 3:16","why":"one short line"}]}';
        $out = $this->ask($system, $data['text'], 800);
        $list = collect($out['passages'] ?? [])->filter(fn ($p) => is_array($p) && is_string($p['ref'] ?? null) && trim($p['ref']) !== '')
            ->map(fn ($p) => ['ref' => mb_substr(trim($p['ref']), 0, 60), 'why' => mb_substr(trim((string) ($p['why'] ?? '')), 0, 200)])
            ->take(5)->values();
        return response()->json(['passages' => $list]);
    }

    public function slides(Request $r): JsonResponse
    {
        $this->allow($r, 'schedule.edit', 'live.control');
        $data = $r->validate(['notes' => 'required|string|max:30000', 'title' => 'nullable|string|max:160']);
        $system = 'You turn a preacher\'s sermon notes into slides for the church screens. Keep the preacher\'s own words and order; '
            . 'do not add new points or new teaching. One idea per slide, at most 3 short lines of at most 12 words each. '
            . 'Put each Bible reference the notes mention in "ref" (form "Book chapter:verse-verse"), on the slide where it is used. '
            . 'At most 30 slides. Start with a title slide (the sermon title, and the preacher if named). '
            . 'Shape: {"title":"sermon title","slides":[{"heading":"short heading or empty","lines":["…"],"ref":"John 3:16 or empty"}]}';
        $text = ($data['title'] ?? '') !== '' ? "Title: {$data['title']}\n\n{$data['notes']}" : $data['notes'];
        $out = $this->ask($system, $text, 4000);
        $slides = collect($out['slides'] ?? [])->filter(fn ($s) => is_array($s))->map(fn ($s) => [
            'heading' => mb_substr(trim((string) ($s['heading'] ?? '')), 0, 120),
            'lines' => self::strings($s['lines'] ?? [], 4, 160),
            'ref' => mb_substr(trim((string) ($s['ref'] ?? '')), 0, 60),
        ])->filter(fn ($s) => $s['heading'] !== '' || $s['lines'] !== [] || $s['ref'] !== '')->take(30)->values();
        return response()->json(['title' => mb_substr(trim((string) ($out['title'] ?? ($data['title'] ?? ''))), 0, 160), 'slides' => $slides]);
    }

    public function summary(Request $r): JsonResponse
    {
        $this->allow($r, 'schedule.edit', 'live.control', 'chat.use');
        $data = $r->validate(['text' => 'required|string|max:60000']);
        $system = 'The text is a sermon as heard by a microphone (it may have recognition mistakes). '
            . 'Write a short, faithful summary for church members: only what the preacher said, no new teaching. '
            . 'Shape: {"title":"…","summary":"3 to 5 sentences","points":["main points, at most 6"],"scriptures":["references mentioned, at most 10"]}';
        $out = $this->ask($system, $data['text'], 1500);
        return response()->json([
            'title' => mb_substr(trim((string) ($out['title'] ?? '')), 0, 160),
            'summary' => mb_substr(trim((string) ($out['summary'] ?? '')), 0, 2000),
            'points' => self::strings($out['points'] ?? [], 6),
            'scriptures' => self::strings($out['scriptures'] ?? [], 10, 60),
        ]);
    }
}
