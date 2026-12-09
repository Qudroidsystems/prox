<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ConnectMessage;
use App\Models\ConnectRequest;
use App\Models\ConnectSong;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * SOLEDAYO Connect: phones send songs and announcements to the media team, the team chats, and
 * everyone can follow what is on the screens. SoleXpro (on the operator's laptop) reads the inbox,
 * shares its song titles and sends what is live.
 */
class ConnectApiController extends Controller
{
    private function fail(int $status, string $code, string $message): never
    {
        abort(response()->json(['error' => $code, 'message' => $message], $status));
    }

    private function allow(Request $r, string ...$permissions): User
    {
        $u = $r->user();
        foreach ($permissions as $p) {
            if ($u->canProx($p)) {
                return $u;
            }
        }
        $this->fail(403, 'not_allowed', 'Your role does not allow this.');
    }

    // ================================================================ home

    /** What the phone's home screen needs: what is live, my requests, the newest message id. */
    public function home(Request $r): JsonResponse
    {
        $u = $r->user();
        return response()->json([
            'live' => $this->livePayload(),
            'mine' => ConnectRequest::with('user', 'reviewer')->where('user_id', $u->id)->latest('id')->limit(20)->get()->map->toApi()->values(),
            'last_message' => (int) ConnectMessage::max('id'),
            'can' => [
                'songs' => $u->canProx('submit.songs'),
                'announcements' => $u->canProx('submit.announcements'),
                'chat' => $u->canProx('chat.use'),
                'urgent' => $u->canProx('chat.urgent'),
                'review' => $u->canProx('inbox.review'),
            ],
        ]);
    }

    // ================================================================ live

    private function livePayload(): ?array
    {
        $raw = Setting::get('connect.live');
        $live = $raw ? json_decode($raw, true) : null;
        if (! is_array($live)) {
            return null;
        }
        $age = now()->timestamp - (int) ($live['at'] ?? 0);
        // Nothing sent for 3 hours: the service is over.
        return $age > 3 * 3600 ? null : [...$live, 'age' => $age];
    }

    public function live(): JsonResponse
    {
        return response()->json(['live' => $this->livePayload()]);
    }

    /** SoleXpro sends what is on the screens (only words and references, never pictures). */
    public function setLive(Request $r): JsonResponse
    {
        $this->allow($r, 'live.control');
        $data = $r->validate([
            'text' => 'nullable|string|max:4000',
            'group' => 'nullable|string|max:160',
            'title' => 'nullable|string|max:160',
            'kind' => 'nullable|string|max:20',
            'service' => 'nullable|string|max:160',
            'clear' => 'nullable|boolean',
        ]);
        Setting::put('connect.live', json_encode([
            'text' => ($data['clear'] ?? false) ? '' : ($data['text'] ?? ''),
            'group' => $data['group'] ?? '',
            'title' => $data['title'] ?? '',
            'kind' => $data['kind'] ?? '',
            'service' => $data['service'] ?? '',
            'at' => now()->timestamp,
        ]));
        return response()->json(['ok' => true]);
    }

    // ================================================================ songs from the SoleXpro library

    public function songs(Request $r): JsonResponse
    {
        $q = trim((string) $r->query('q', ''));
        $songs = ConnectSong::query()
            ->when($q !== '', fn ($x) => $x->where('title', 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%'))
            ->orderBy('title')->limit(40)->get(['id', 'title', 'credit', 'parts']);
        return response()->json(['songs' => $songs]);
    }

    /** SoleXpro replaces the list with its library's titles. */
    public function shareSongs(Request $r): JsonResponse
    {
        $this->allow($r, 'songs.edit', 'inbox.review');
        $data = $r->validate([
            'songs' => 'present|array|max:5000',
            'songs.*.title' => 'required|string|max:160',
            'songs.*.credit' => 'nullable|string|max:160',
            'songs.*.parts' => 'nullable|string|max:200',
        ]);
        DB::transaction(function () use ($data) {
            ConnectSong::query()->delete();
            foreach (array_chunk($data['songs'], 500) as $chunk) {
                ConnectSong::insert(array_map(fn ($s) => [
                    'title' => $s['title'],
                    'credit' => $s['credit'] ?? null,
                    'parts' => $s['parts'] ?? null,
                ], $chunk));
            }
        });
        return response()->json(['ok' => true, 'count' => count($data['songs'])]);
    }

    // ================================================================ requests

    public function send(Request $r): JsonResponse
    {
        $kind = $r->input('kind');
        $u = match ($kind) {
            'song' => $this->allow($r, 'submit.songs'),
            'announcement' => $this->allow($r, 'submit.announcements'),
            default => $this->fail(422, 'invalid', 'Choose a song or an announcement.'),
        };
        $data = $r->validate([
            'title' => 'required|string|max:160',
            'body' => 'nullable|string|max:20000',
            'details' => 'nullable', // JSON object, or a JSON string when sent with a picture
            'service_date' => 'nullable|date',
            'picture' => 'nullable|image|max:8192',
        ]);
        $details = $data['details'] ?? [];
        if (is_string($details)) {
            $details = json_decode($details, true) ?: [];
        }
        if (! is_array($details) || strlen(json_encode($details)) > 4000) {
            $this->fail(422, 'invalid', 'The details are not right.');
        }
        $picture = null;
        if ($r->hasFile('picture')) {
            $picture = Str::random(24) . '.' . ($r->file('picture')->extension() ?: 'jpg');
            $r->file('picture')->storeAs('connect', $picture, 'local');
        }
        $req = ConnectRequest::create([
            'user_id' => $u->id,
            'kind' => $kind,
            'title' => $data['title'],
            'body' => $data['body'] ?? null,
            'details' => $details,
            'service_date' => $data['service_date'] ?? null,
            'picture' => $picture,
            'status' => 'waiting',
        ]);
        return response()->json($req->load('user')->toApi(), 201);
    }

    public function mine(Request $r): JsonResponse
    {
        return response()->json([
            'requests' => ConnectRequest::with('user', 'reviewer')->where('user_id', $r->user()->id)->latest('id')->limit(50)->get()->map->toApi()->values(),
        ]);
    }

    /** The media team's inbox: waiting first, then the last few days' answered ones. */
    public function inbox(Request $r): JsonResponse
    {
        $this->allow($r, 'inbox.review');
        $after = (int) $r->query('after', 0);
        $list = ConnectRequest::with('user', 'reviewer')
            ->where(fn ($q) => $q->where('status', 'waiting')->orWhere('updated_at', '>=', now()->subDays(3)))
            ->when($after > 0, fn ($q) => $q->where('id', '>', $after))
            ->orderByRaw("case when status = 'waiting' then 0 else 1 end")->latest('id')->limit(100)->get();
        return response()->json([
            'requests' => $list->map->toApi()->values(),
            'waiting' => ConnectRequest::where('status', 'waiting')->count(),
        ]);
    }

    public function review(Request $r, ConnectRequest $request): JsonResponse
    {
        $u = $this->allow($r, 'inbox.review');
        $data = $r->validate(['status' => 'required|in:accepted,returned,waiting', 'reply' => 'nullable|string|max:500']);
        $request->update([
            'status' => $data['status'],
            'reply' => $data['reply'] ?? $request->reply,
            'reviewed_by' => $u->id,
            'reviewed_at' => now(),
        ]);
        return response()->json($request->fresh(['user', 'reviewer'])->toApi());
    }

    public function picture(Request $r, ConnectRequest $request): StreamedResponse
    {
        $u = $r->user();
        if ($request->user_id !== $u->id && ! $u->canProx('inbox.review')) {
            $this->fail(403, 'not_allowed', 'Your role does not allow this.');
        }
        if (! $request->picture || ! Storage::disk('local')->exists('connect/' . $request->picture)) {
            $this->fail(404, 'not_found', 'No picture.');
        }
        return Storage::disk('local')->response('connect/' . $request->picture);
    }

    /** The sender takes back a request the media team has not answered yet. */
    public function withdraw(Request $r, ConnectRequest $request): JsonResponse
    {
        if ($request->user_id !== $r->user()->id) {
            $this->fail(403, 'not_allowed', 'Only the sender can take it back.');
        }
        if ($request->status !== 'waiting') {
            $this->fail(409, 'answered', 'The media team has already answered it.');
        }
        if ($request->picture) {
            Storage::disk('local')->delete('connect/' . $request->picture);
        }
        $request->delete();
        return response()->json(['ok' => true]);
    }

    // ================================================================ team chat

    public function messages(Request $r): JsonResponse
    {
        $this->allow($r, 'chat.use', 'inbox.review', 'live.control');
        $after = (int) $r->query('after', 0);
        $list = ConnectMessage::query()
            ->when($after > 0, fn ($q) => $q->where('id', '>', $after), fn ($q) => $q->where('created_at', '>=', now()->subDays(2)))
            ->orderByDesc('id')->limit(100)->get()->reverse()->values();
        return response()->json(['messages' => $list->map->toApi()->values()]);
    }

    public function say(Request $r): JsonResponse
    {
        $u = $this->allow($r, 'chat.use', 'inbox.review', 'live.control');
        $data = $r->validate(['text' => 'required|string|max:1000', 'urgent' => 'nullable|boolean', 'label' => 'nullable|string|max:80']);
        $urgent = (bool) ($data['urgent'] ?? false);
        if ($urgent && ! $u->canProx('chat.urgent')) {
            $this->fail(403, 'not_allowed', 'Your role cannot send urgent messages.');
        }
        $m = ConnectMessage::create([
            'user_id' => $u->id,
            'name' => $u->name,
            'label' => $data['label'] ?? ($u->is_super ? 'Admin' : ($u->roleSummary() !== 'No role yet' ? $u->roleSummary() : null)),
            'text' => trim($data['text']),
            'urgent' => $urgent,
        ]);
        return response()->json($m->toApi(), 201);
    }
}
