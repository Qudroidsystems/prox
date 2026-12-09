<?php

namespace Tests\Feature;

use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** SOLEDAYO Connect (songs, announcements, team chat, live words) and the AI help. */
class ConnectTest extends TestCase
{
    use RefreshDatabase;

    private string $admin;

    private function as(string $token): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withHeader('Authorization', "Bearer $token");
    }

    /** A person with one of the starter roles; returns their token. */
    private function person(string $name, string $role): string
    {
        $this->admin ??= $this->postJson('/api/prox/setup', ['name' => 'Eliab', 'email' => 'admin@church.org', 'password' => 'secret123', 'church' => 'THE EXPRESSION CHURCH'])->json('token');
        $email = strtolower($name) . '@church.org';
        $u = $this->as($this->admin)->postJson('/api/prox/users', ['name' => $name, 'email' => $email, 'password' => 'password1'])->assertCreated()->json();
        $this->as($this->admin)->postJson("/api/prox/users/{$u['id']}/roles", ['role_id' => Role::where('name', $role)->value('id')])->assertCreated();
        return $this->postJson('/api/prox/auth/login', ['email' => $email, 'password' => 'password1'])->json('token');
    }

    public function test_choir_sends_a_song_and_the_media_team_accepts_it(): void
    {
        $bisi = $this->person('Bisi', 'Choir Member');
        $media = $this->person('Tolu', 'Lead Operator');

        // SoleXpro shares its library; the choir finds the song.
        $this->as($media)->postJson('/api/prox/connect/songs', ['songs' => [
            ['title' => 'Way Maker', 'credit' => 'Sinach', 'parts' => '4 verses, chorus, bridge'],
            ['title' => 'Great Are You Lord'],
        ]])->assertOk()->assertJson(['count' => 2]);
        $this->as($bisi)->getJson('/api/prox/connect/songs?q=way')->assertOk()->assertJsonCount(1, 'songs')->assertJsonPath('songs.0.credit', 'Sinach');
        $this->as($bisi)->postJson('/api/prox/connect/songs', ['songs' => []])->assertStatus(403);

        $home = $this->as($bisi)->getJson('/api/prox/connect/home')->assertOk();
        $home->assertJsonPath('can.songs', true)->assertJsonPath('can.announcements', false)->assertJsonPath('can.review', false);

        $sent = $this->as($bisi)->postJson('/api/prox/connect/requests', [
            'kind' => 'song', 'title' => 'Way Maker', 'service_date' => '2026-12-06',
            'details' => ['when' => 'After the offering', 'order' => ['V1', 'C', 'V2', 'C', 'B', 'B', 'C'], 'note' => 'Bridge twice'],
        ])->assertCreated()->assertJsonPath('status', 'waiting')->assertJsonPath('from.name', 'Bisi')->json();

        // A choir member cannot send announcements or read the inbox.
        $this->as($bisi)->postJson('/api/prox/connect/requests', ['kind' => 'announcement', 'title' => 'X'])->assertStatus(403);
        $this->as($bisi)->getJson('/api/prox/connect/inbox')->assertStatus(403);

        $inbox = $this->as($media)->getJson('/api/prox/connect/inbox')->assertOk()->assertJson(['waiting' => 1]);
        $inbox->assertJsonPath('requests.0.details.order.4', 'B');
        $this->as($media)->postJson("/api/prox/connect/requests/{$sent['id']}/review", ['status' => 'accepted', 'reply' => 'Added after the offering'])
            ->assertOk()->assertJsonPath('reviewed_by', 'Tolu');
        $this->as($bisi)->getJson('/api/prox/connect/requests')->assertJsonPath('requests.0.status', 'accepted')->assertJsonPath('requests.0.reply', 'Added after the offering');
        // Answered: it cannot be taken back.
        $this->as($bisi)->deleteJson("/api/prox/connect/requests/{$sent['id']}")->assertStatus(409);
    }

    public function test_usher_sends_an_announcement_with_a_picture(): void
    {
        Storage::fake('local');
        $ada = $this->person('Ada', 'Usher');
        $media = $this->person('Tolu', 'Lead Operator');
        $sent = $this->as($ada)->post('/api/prox/connect/requests', [
            'kind' => 'announcement', 'title' => 'Youth Retreat on Saturday', 'body' => '10am at the church hall',
            'details' => json_encode(['show' => ['before', 'announcements'], 'until' => '2026-12-12']),
            'picture' => UploadedFile::fake()->image('flyer.jpg', 800, 600),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('has_picture', true)->assertJsonPath('details.until', '2026-12-12')->json();
        $this->as($media)->get("/api/prox/connect/requests/{$sent['id']}/picture")->assertOk();
        $other = $this->person('Kunle', 'Choir Member');
        $this->as($other)->getJson("/api/prox/connect/requests/{$sent['id']}/picture")->assertStatus(403);
        // Not answered yet: the usher can take it back.
        $this->as($ada)->deleteJson("/api/prox/connect/requests/{$sent['id']}")->assertOk();
        $this->as($media)->getJson('/api/prox/connect/inbox')->assertJson(['waiting' => 0]);
    }

    public function test_team_chat_and_urgent_messages(): void
    {
        $pastor = $this->person('Pastor', 'Pastor');
        $choir = $this->person('Bisi', 'Choir Member');
        $first = $this->as($pastor)->postJson('/api/prox/connect/messages', ['text' => 'Put Jeremiah 29:11 up now', 'urgent' => true])
            ->assertCreated()->assertJsonPath('urgent', true)->assertJsonPath('label', 'Pastor')->json();
        $this->as($choir)->postJson('/api/prox/connect/messages', ['text' => 'Urgent!', 'urgent' => true])->assertStatus(403);
        $this->as($choir)->postJson('/api/prox/connect/messages', ['text' => 'Ready for Way Maker'])->assertCreated();
        $this->as($pastor)->getJson('/api/prox/connect/messages')->assertJsonCount(2, 'messages')->assertJsonPath('messages.0.text', 'Put Jeremiah 29:11 up now');
        $this->as($pastor)->getJson("/api/prox/connect/messages?after={$first['id']}")->assertJsonCount(1, 'messages')->assertJsonPath('messages.0.name', 'Bisi');
    }

    public function test_following_what_is_live(): void
    {
        $media = $this->person('Tolu', 'Lead Operator');
        $choir = $this->person('Bisi', 'Choir Member');
        $this->as($choir)->getJson('/api/prox/connect/live')->assertJson(['live' => null]);
        $this->as($choir)->postJson('/api/prox/connect/live', ['text' => 'x'])->assertStatus(403);
        $this->as($media)->postJson('/api/prox/connect/live', ['text' => 'For I know the plans I have for you', 'group' => 'Jeremiah 29:11', 'title' => 'Jeremiah 29:11-13', 'kind' => 'scripture'])->assertOk();
        $this->as($choir)->getJson('/api/prox/connect/home')->assertJsonPath('live.group', 'Jeremiah 29:11')->assertJsonPath('live.kind', 'scripture');
        $this->as($media)->postJson('/api/prox/connect/live', ['text' => 'hidden', 'clear' => true])->assertOk();
        $this->as($choir)->getJson('/api/prox/connect/live')->assertJsonPath('live.text', '');
    }

    public function test_ai_help(): void
    {
        $media = $this->person('Tolu', 'Lead Operator');
        $choir = $this->person('Bisi', 'Choir Member');

        config(['services.anthropic.key' => '']);
        $this->as($media)->getJson('/api/prox/ai/status')->assertJson(['enabled' => false]);
        $this->as($media)->postJson('/api/prox/ai/passages', ['text' => 'God so loved the world'])->assertStatus(503)->assertJson(['error' => 'ai_off']);

        config(['services.anthropic.key' => 'test-key', 'services.anthropic.model' => 'claude-sonnet-5-5']);
        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push(['content' => [['type' => 'text', 'text' => "```json\n{\"passages\":[{\"ref\":\"John 3:16\",\"why\":\"God so loved the world\"},{\"ref\":\"\"}]}\n```"]]])
            ->push(['content' => [['type' => 'text', 'text' => '{"title":"Plans of Peace","slides":[{"heading":"Plans of Peace","lines":["Pastor Soledayo"],"ref":""},{"heading":"","lines":["God knows the plans"],"ref":"Jeremiah 29:11"},{"nonsense":true}]}']]])
            ->push(['error' => ['message' => 'overloaded']], 529)]);

        $this->as($media)->postJson('/api/prox/ai/passages', ['text' => 'God so loved the world', 'mode' => 'preacher'])
            ->assertOk()->assertJsonCount(1, 'passages')->assertJsonPath('passages.0.ref', 'John 3:16');
        Http::assertSent(fn ($req) => $req->hasHeader('x-api-key', 'test-key') && $req['model'] === 'claude-sonnet-5-5');

        $this->as($media)->postJson('/api/prox/ai/slides', ['notes' => "Plans of Peace\n1. God knows the plans (Jer 29:11)"])
            ->assertOk()->assertJsonCount(2, 'slides')->assertJsonPath('slides.1.ref', 'Jeremiah 29:11')->assertJsonPath('title', 'Plans of Peace');

        $this->as($media)->postJson('/api/prox/ai/summary', ['text' => 'a sermon'])->assertStatus(502)->assertJson(['error' => 'ai_failed']);
        $this->as($choir)->postJson('/api/prox/ai/slides', ['notes' => 'x'])->assertStatus(403);
    }
}
