<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AiUsage;
use App\Support\Claude;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * AI help for the media team, answered by Claude with the church's key (kept on this server):
 *  - passages: Bible passages that fit what the preacher is saying, or what the operator types
 *  - slides:   sermon notes turned into ready slides (points and scriptures)
 *  - summary:  a sermon's words (from the microphone) turned into a short summary for the church
 *  - outline:  a sermon outline from a topic or passage (for the preacher's notes and the slides)
 *  - translate: song lines or slides into another language (Yoruba, French…), one line for one line
 *  - word:     the Greek or Hebrew word behind an English word in a verse
 *  - songs:    songs from the church's own library that fit a theme or a sermon
 * Every request is counted (ai_usages) and a daily limit protects the church's AI bill.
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

    private function ask(string $feature, string $system, string $text, int $max = 2000): array
    {
        $limit = (int) config('services.anthropic.daily_limit');
        if ($limit > 0 && AiUsage::where('created_at', '>=', now()->startOfDay())->count() >= $limit) {
            $this->fail(429, 'ai_limit', "Today's AI allowance ($limit requests) is used up. It starts again tomorrow.");
        }
        $log = fn (bool $ok) => AiUsage::create([
            'user_id' => request()->user()?->id, 'feature' => $feature, 'ok' => $ok,
            'input_tokens' => Claude::$lastUsage['input'], 'output_tokens' => Claude::$lastUsage['output'],
        ]);
        try {
            $out = Claude::json($system, $text, $max);
            $log(true);
            return $out;
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'ai_off') {
                $this->fail(503, 'ai_off', 'The AI features are off: add ANTHROPIC_API_KEY to the server\'s .env.');
            }
            $log(false);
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
        $limit = (int) config('services.anthropic.daily_limit');
        return response()->json([
            'enabled' => Claude::enabled(),
            'model' => Claude::enabled() ? config('services.anthropic.model') : null,
            'features' => ['passages', 'slides', 'summary', 'outline', 'translate', 'word', 'songs'],
            'daily_limit' => $limit ?: null,
            'used_today' => AiUsage::where('created_at', '>=', now()->startOfDay())->count(),
        ]);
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
        $out = $this->ask('passages', $system, $data['text'], 800);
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
        $out = $this->ask('slides', $system, $text, 4000);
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
        $out = $this->ask('summary', $system, $data['text'], 1500);
        return response()->json([
            'title' => mb_substr(trim((string) ($out['title'] ?? '')), 0, 160),
            'summary' => mb_substr(trim((string) ($out['summary'] ?? '')), 0, 2000),
            'points' => self::strings($out['points'] ?? [], 6),
            'scriptures' => self::strings($out['scriptures'] ?? [], 10, 60),
        ]);
    }

    public function outline(Request $r): JsonResponse
    {
        $this->allow($r, 'schedule.edit', 'live.control');
        $data = $r->validate(['topic' => 'required|string|max:2000', 'minutes' => 'nullable|integer|min:5|max:120', 'audience' => 'nullable|string|max:120']);
        $system = 'You help a Christian preacher prepare. From the topic or passage given, write a clear sermon outline the preacher can adapt. '
            . 'Stay faithful to the Bible text; do not invent quotations. ' . (! empty($data['minutes']) ? "It is for about {$data['minutes']} minutes. " : '')
            . (! empty($data['audience']) ? "The audience: {$data['audience']}. " : '')
            . 'At most 6 points, each with a short heading, one supporting Bible reference ("Book chapter:verse-verse") and one or two lines of notes. '
            . 'Shape: {"title":"…","big_idea":"one sentence","points":[{"heading":"…","ref":"John 3:16","notes":"…"}],"scriptures":["every reference used"],"close":"one line for the altar call or response"}';
        $out = $this->ask('outline', $system, $data['topic'], 2500);
        return response()->json([
            'title' => mb_substr(trim((string) ($out['title'] ?? '')), 0, 160),
            'big_idea' => mb_substr(trim((string) ($out['big_idea'] ?? '')), 0, 400),
            'points' => collect($out['points'] ?? [])->filter(fn ($p) => is_array($p))->map(fn ($p) => [
                'heading' => mb_substr(trim((string) ($p['heading'] ?? '')), 0, 160),
                'ref' => mb_substr(trim((string) ($p['ref'] ?? '')), 0, 60),
                'notes' => mb_substr(trim((string) ($p['notes'] ?? '')), 0, 600),
            ])->filter(fn ($p) => $p['heading'] !== '')->take(6)->values(),
            'scriptures' => self::strings($out['scriptures'] ?? [], 15, 60),
            'close' => mb_substr(trim((string) ($out['close'] ?? '')), 0, 400),
        ]);
    }

    public function translate(Request $r): JsonResponse
    {
        $this->allow($r, 'songs.edit', 'live.control');
        $data = $r->validate(['lines' => 'required|array|min:1|max:200', 'lines.*' => 'nullable|string|max:300', 'language' => 'required|string|max:40', 'kind' => 'nullable|in:song,scripture,announcement']);
        $kind = $data['kind'] ?? 'song';
        $system = "Translate church {$kind} text into {$data['language']} for the screens. Give exactly one translated line for each line given, in the same order; "
            . 'keep empty lines empty. Keep it natural and singable for songs, reverent for scripture, and keep names of God as churches in that language say them. '
            . 'Shape: {"lines":["…"]}';
        $lines = array_map(fn ($l) => (string) $l, $data['lines']);
        $out = $this->ask('translate', $system, json_encode(['lines' => $lines], JSON_UNESCAPED_UNICODE), 4000);
        $got = array_values(array_map(fn ($l) => is_string($l) ? mb_substr(trim($l), 0, 400) : '', is_array($out['lines'] ?? null) ? $out['lines'] : []));
        if (count($got) !== count($lines)) {
            $this->fail(502, 'ai_failed', 'The translation came back with a different number of lines. Try again.');
        }
        return response()->json(['language' => $data['language'], 'lines' => $got]);
    }

    public function word(Request $r): JsonResponse
    {
        $this->allow($r, 'bible.show', 'live.control');
        $data = $r->validate(['ref' => 'required|string|max:60', 'word' => 'required|string|max:60', 'text' => 'nullable|string|max:2000']);
        $system = 'You are a careful Bible language helper for a church screen. Given a verse reference, the verse text if known, and an English word in it, '
            . 'give the original Greek (New Testament) or Hebrew/Aramaic (Old Testament) word behind it. Give the Strong\'s number only if you are sure, else an empty string. '
            . 'Shape: {"language":"Greek|Hebrew|Aramaic","original":"word in its script","transliteration":"…","strongs":"G26 or empty","meaning":"short gloss","explanation":"two plain sentences a congregation understands"}';
        $out = $this->ask('word', $system, "Verse: {$data['ref']}
Text: " . ($data['text'] ?? '(not given)') . "
English word: {$data['word']}", 600);
        $strongs = strtoupper(trim((string) ($out['strongs'] ?? '')));
        return response()->json([
            'ref' => $data['ref'],
            'word' => $data['word'],
            'language' => in_array($out['language'] ?? '', ['Greek', 'Hebrew', 'Aramaic'], true) ? $out['language'] : null,
            'original' => mb_substr(trim((string) ($out['original'] ?? '')), 0, 60),
            'transliteration' => mb_substr(trim((string) ($out['transliteration'] ?? '')), 0, 60),
            'strongs' => preg_match('/^[GH]\d{1,5}$/', $strongs) ? $strongs : null,
            'meaning' => mb_substr(trim((string) ($out['meaning'] ?? '')), 0, 160),
            'explanation' => mb_substr(trim((string) ($out['explanation'] ?? '')), 0, 600),
        ]);
    }

    public function songs(Request $r): JsonResponse
    {
        $this->allow($r, 'schedule.edit', 'live.control', 'songs.edit');
        $data = $r->validate(['theme' => 'required|string|max:2000', 'titles' => 'required|array|min:1|max:3000', 'titles.*' => 'string|max:160', 'count' => 'nullable|integer|min:1|max:10']);
        $count = $data['count'] ?? 5;
        $titles = array_values(array_unique(array_filter(array_map('trim', $data['titles']))));
        $system = "A church media team needs songs for a theme or sermon. Choose at most $count songs ONLY from the church's list of titles given, "
            . 'the best fit first, and say in one short line why each fits. Never suggest a title that is not in the list. '
            . 'Shape: {"songs":[{"title":"exactly as in the list","why":"…"}]}';
        $out = $this->ask('songs', $system, json_encode(['theme' => $data['theme'], 'titles' => $titles], JSON_UNESCAPED_UNICODE), 1200);
        $known = array_change_key_case(array_flip($titles), CASE_LOWER);
        $songs = collect($out['songs'] ?? [])->filter(fn ($s) => is_array($s) && is_string($s['title'] ?? null) && isset($known[mb_strtolower(trim($s['title']))]))
            ->map(fn ($s) => ['title' => $titles[$known[mb_strtolower(trim($s['title']))]], 'why' => mb_substr(trim((string) ($s['why'] ?? '')), 0, 200)])
            ->unique('title')->take($count)->values();
        return response()->json(['songs' => $songs]);
    }
}
