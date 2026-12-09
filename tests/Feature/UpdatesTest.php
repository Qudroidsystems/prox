<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\LibraryItem;
use App\Models\Release;
use App\Support\Installer;
use App\Support\Licensing;
use App\Support\Signer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The update check and the content library the apps download from. */
class UpdatesTest extends TestCase
{
    use RefreshDatabase;

    private const M = 'machine-aaaaaaaaaaaaaaaa';

    protected function setUp(): void
    {
        parent::setUp();
        config(['xpro.sign_secret' => Signer::newKeys()[0]]);
    }

    public function test_update_check_gathers_notes_and_must_install(): void
    {
        Release::create(['product' => 'xpro', 'platform' => 'macos', 'arch' => 'arm64', 'version' => '3.4.0', 'url' => 'https://x.test/340.dmg', 'notes' => '- Old']);
        Release::create(['product' => 'xpro', 'platform' => 'macos', 'arch' => 'arm64', 'version' => '3.4.1', 'url' => 'https://x.test/341.dmg', 'notes' => '- Fixes a crash on start', 'mandatory' => true]);
        Release::create(['product' => 'xpro', 'platform' => 'macos', 'arch' => 'arm64', 'version' => '3.5.0', 'url' => 'https://x.test/350.dmg', 'title' => 'Crew chat', 'notes' => "- Crew chat\n- Faster search", 'sha256' => str_repeat('a', 64)]);
        Release::create(['product' => 'xpro', 'platform' => 'macos', 'arch' => 'x64', 'version' => '3.5.0', 'url' => 'https://x.test/350-intel.dmg']);
        Release::create(['product' => 'xpro', 'platform' => 'macos', 'arch' => 'arm64', 'channel' => 'beta', 'version' => '3.6.0', 'url' => 'https://x.test/360.dmg']);

        $this->getJson('/api/v1/updates?platform=macos&arch=arm64&version=3.4.0')->assertOk()->assertJson([
            'update_available' => true, 'version' => '3.5.0', 'url' => 'https://x.test/350.dmg', 'mandatory' => true, 'covered' => null,
            'notes' => [['version' => '3.5.0', 'changes' => ['Crew chat', 'Faster search']], ['version' => '3.4.1', 'changes' => ['Fixes a crash on start']]],
        ]);
        $this->getJson('/api/v1/updates?platform=macos&arch=x64&version=3.4.1')->assertJson(['version' => '3.5.0', 'url' => 'https://x.test/350-intel.dmg', 'mandatory' => false]);
        $this->getJson('/api/v1/updates?platform=macos&arch=arm64&version=3.5.0')->assertJson(['update_available' => false, 'latest' => '3.5.0']);
        $this->getJson('/api/v1/updates?platform=macos&arch=arm64&version=3.5.0&channel=beta')->assertJson(['update_available' => true, 'version' => '3.6.0']);
        $this->getJson('/api/v1/updates?platform=macos&version=x')->assertStatus(422)->assertJson(['error' => 'invalid']);
        // The older endpoint still answers the same way (apps already in churches use it).
        $this->getJson('/api/v1/releases/latest?platform=macos&arch=arm64')->assertJson(['version' => '3.5.0']);
    }

    public function test_update_check_says_when_the_licence_updates_ended(): void
    {
        $c = Customer::factory()->create();
        $l = Licensing::create($c, 'standard');
        Release::create(['product' => 'xpro', 'platform' => 'windows', 'arch' => 'x64', 'version' => '4.0.0', 'url' => 'https://x.test/4.exe']);
        $this->getJson("/api/v1/updates?platform=windows&version=3.0.0&key={$l->key}")->assertJson(['covered' => true, 'renew_url' => null]);
        $l->update(['updates_until' => now()->subDays(10)->toDateString()]);
        $this->getJson("/api/v1/updates?platform=windows&version=3.0.0&key={$l->key}")->assertJson(['covered' => false])->assertJsonPath('renew_url', route('buy', 'renewal'));
    }

    public function test_library_lists_and_guards_licensed_downloads(): void
    {
        Storage::fake('local');
        $admin = Installer::install(['name' => 'Eliab', 'email' => 'admin@church.org', 'password' => 'secret123', 'church' => 'TEC']);
        $this->actingAs($admin)->post('/console/library', ['kind' => 'songs', 'product' => 'xpro', 'title' => 'Yoruba hymns', 'language' => 'Yoruba', 'access' => 'licensed', 'item_count' => 600,
            'file' => UploadedFile::fake()->createWithContent('hymns.zip', 'PK-zip-bytes')])->assertRedirect();
        $this->actingAs($admin)->post('/console/library', ['kind' => 'theme', 'product' => 'xpro', 'title' => 'Minimal white', 'access' => 'free', 'url' => 'https://x.test/minimal.zip'])->assertRedirect();
        $this->actingAs($admin)->post('/console/library', ['kind' => 'theme', 'product' => 'xpro', 'title' => 'No file', 'access' => 'free'])->assertSessionHasErrors('file');

        $hymns = LibraryItem::where('slug', 'yoruba-hymns')->first();
        $this->assertSame(hash('sha256', 'PK-zip-bytes'), $hymns->sha256);
        $this->getJson('/api/v1/library')->assertOk()->assertJsonCount(2, 'items')->assertJsonPath('items.0.slug', 'yoruba-hymns');
        $this->getJson('/api/v1/library?kind=theme')->assertJsonCount(1, 'items');
        $this->getJson('/api/v1/library?q=yoruba')->assertJsonCount(1, 'items');

        $this->get('/api/v1/library/minimal-white/download')->assertRedirect('https://x.test/minimal.zip');
        $this->getJson('/api/v1/library/yoruba-hymns/download')->assertStatus(402)->assertJson(['error' => 'licence_needed']);

        $l = Licensing::create(Customer::factory()->create(), 'pro');
        $this->getJson("/api/v1/library/yoruba-hymns/download?key={$l->key}&machine=" . self::M)->assertStatus(403);
        $l->activations()->create(['machine' => self::M]);
        $res = $this->get("/api/v1/library/yoruba-hymns/download?key={$l->key}&machine=" . self::M);
        $res->assertOk();
        $this->assertSame('PK-zip-bytes', $res->streamedContent());
        $this->assertSame(1, $hymns->fresh()->downloads);

        $this->get('/library')->assertOk()->assertSee('Yoruba hymns')->assertSee('LICENSED')->assertSee('Minimal white');
        $this->actingAs($admin)->delete("/console/library/{$hymns->id}")->assertRedirect();
        Storage::disk('local')->assertMissing($hymns->file_path);
    }
}
