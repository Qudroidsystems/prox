<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Talks to Claude (Anthropic) for the AI features. The key stays on this server (.env ANTHROPIC_API_KEY);
 * the apps never see it. Each call asks for JSON and returns it as an array.
 */
class Claude
{
    /** Tokens used by the last answer: ['input' => n, 'output' => n]. */
    public static array $lastUsage = ['input' => 0, 'output' => 0];

    public static function enabled(): bool
    {
        return (string) config('services.anthropic.key') !== '';
    }

    /** Asks with [system] instructions and the [user] text; returns the JSON object in the answer. */
    public static function json(string $system, string $user, int $maxTokens = 2000): array
    {
        if (! self::enabled()) {
            throw new RuntimeException('ai_off');
        }
        self::$lastUsage = ['input' => 0, 'output' => 0];
        $res = Http::withHeaders([
            'x-api-key' => config('services.anthropic.key'),
            'anthropic-version' => '2023-06-01',
        ])->timeout(60)->post('https://api.anthropic.com/v1/messages', [
            'model' => config('services.anthropic.model'),
            'max_tokens' => $maxTokens,
            'system' => $system . "\n\nAnswer with one JSON object only, no other words.",
            'messages' => [['role' => 'user', 'content' => $user]],
        ]);
        if (! $res->successful()) {
            throw new RuntimeException('ai_failed: ' . ($res->json('error.message') ?? $res->status()));
        }
        self::$lastUsage = ['input' => (int) $res->json('usage.input_tokens', 0), 'output' => (int) $res->json('usage.output_tokens', 0)];
        $text = collect($res->json('content') ?? [])->where('type', 'text')->pluck('text')->implode('');
        return self::parse($text);
    }

    /** The first {...} object in [text] (models sometimes wrap it in ```json fences). */
    public static function parse(string $text): array
    {
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end < $start) {
            throw new RuntimeException('ai_failed: no JSON in the answer');
        }
        $data = json_decode(substr($text, $start, $end - $start + 1), true);
        if (! is_array($data)) {
            throw new RuntimeException('ai_failed: the answer was not valid JSON');
        }
        return $data;
    }
}
