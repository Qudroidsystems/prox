<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\DownloadEvent;
use App\Models\Guide;
use App\Models\Release;
use App\Models\SiteVisit;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Installer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** The SoleXpro website's new pages: downloads per chip, release notes, help guides, contact, and their console pages. */
class WebsiteTest extends TestCase
{
    use RefreshDatabase;

    private function releases(): void
    {
        Release::create(['product' => 'xpro', 'platform' => 'macos', 'arch' => 'arm64', 'version' => '3.4.0', 'url' => 'https://x.test/old.dmg', 'notes' => 'Old things']);
        Release::create(['product' => 'xpro', 'platform' => 'macos', 'arch' => 'arm64', 'version' => '3.5.0', 'title' => 'Crew chat', 'url' => 'https://x.test/arm.dmg', 'size' => 180 * 1048576, 'notes' => "- Crew chat on the desk\n- Faster Bible search"]);
        Release::create(['product' => 'xpro', 'platform' => 'macos', 'arch' => 'x64', 'version' => '3.5.0', 'url' => 'https://x.test/intel.dmg']);
        Release::create(['product' => 'xpro', 'platform' => 'windows', 'arch' => 'x64', 'version' => '3.5.0', 'url' => 'https://x.test/setup.exe']);
        Release::create(['product' => 'xpro', 'platform' => 'windows', 'arch' => 'x64', 'channel' => 'beta', 'version' => '3.6.0', 'url' => 'https://x.test/beta.exe', 'notes' => '- Something new']);
    }

    public function test_home_shows_the_newest_version_and_one_button_per_chip(): void
    {
        $this->releases();
        $this->get('/')->assertOk()
            ->assertSee('v3.5.0')->assertSee('Apple silicon')->assertSee('Intel')
            ->assertSee("What's new in SoleXpro 3.5.0", false)->assertSee('Crew chat on the desk')
            ->assertSee('Developed by')->assertSee('Owned by')
            ->assertSee(route('download', ['mac', 'arm64']), false);
        $this->assertSame(1, (int) SiteVisit::where('path', '/')->value('views'));
    }

    public function test_downloads_go_to_the_right_chip_and_are_counted(): void
    {
        $this->releases();
        $this->get('/download/mac/arm64')->assertRedirect('https://x.test/arm.dmg');
        $this->get('/download/mac/x64')->assertRedirect('https://x.test/intel.dmg');
        $this->get('/download/windows')->assertRedirect('https://x.test/setup.exe'); // the beta is not offered by default
        $this->get('/download/linux')->assertRedirect('/downloads');
        $this->assertSame(3, DownloadEvent::count());
        $this->assertSame(1, Release::where('url', 'https://x.test/arm.dmg')->value('downloads'));
        $this->get('/downloads')->assertOk()->assertSee('180 MB')->assertSee('Older versions')->assertSee('BETA 3.6.0')->assertSee('https://x.test/old.dmg', false);
    }

    public function test_changelog_lists_every_version(): void
    {
        $this->releases();
        $this->get('/changelog')->assertOk()->assertSeeInOrder(['v3.6.0', 'v3.5.0', 'v3.4.0'])->assertSee('Faster Bible search');
        $this->get('/changelog?app=timer')->assertOk()->assertSee('first version is on its way');
    }

    public function test_help_guides_are_searchable_and_safe(): void
    {
        $g = Guide::create(['title' => 'Show the stage display', 'category' => 'Screens', 'body' => "## Steps\n\n- Open **Outputs**\n\n<script>alert(1)</script>", 'video_url' => 'https://youtu.be/dQw4w9WgXcQ']);
        Guide::create(['title' => 'Hidden draft', 'category' => 'Screens', 'body' => 'x', 'published' => false]);
        $this->assertSame('show-the-stage-display', $g->slug);
        $this->get('/help')->assertOk()->assertSee('Show the stage display')->assertDontSee('Hidden draft');
        $this->get('/help?q=stage')->assertOk()->assertSee('1 guide');
        $this->get('/help/show-the-stage-display')->assertOk()->assertSee('<strong>Outputs</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false);
        $this->get('/help/hidden-draft')->assertNotFound();
    }

    public function test_contact_page_makes_a_message_that_staff_answer(): void
    {
        Mail::fake();
        config(['xpro.support_email' => 'help@solexpro.test']);
        $this->get('/contact')->assertOk();
        $this->post('/contact', ['name' => 'Ada', 'email' => 'ada@church.test', 'topic' => 'bug', 'subject' => 'Stage screen black', 'message' => 'The stage display stays black on Windows.'])
            ->assertRedirect('/contact')->assertSessionHas('notice');
        $this->post('/contact', ['name' => 'Bot', 'email' => 'b@x.test', 'topic' => 'bug', 'subject' => 'x', 'message' => 'spam spam spam', 'website' => 'http://spam'])->assertRedirect();
        $this->assertSame(1, Ticket::count());

        $admin = Installer::install(['name' => 'Eliab', 'email' => 'admin@church.org', 'password' => 'secret123', 'church' => 'TEC']);
        $t = Ticket::first();
        $this->actingAs($admin)->get('/console/messages')->assertOk()->assertSee('Stage screen black');
        $this->actingAs($admin)->get("/console/messages/{$t->id}")->assertOk()->assertSee('stays black');
        $this->actingAs($admin)->post("/console/messages/{$t->id}/reply", ['reply' => 'Update to 3.5.0, it is fixed there.'])->assertRedirect('/console/messages');
        $this->assertSame('answered', $t->fresh()->status);
        $this->assertTrue(AuditLog::where('action', 'ticket.answered')->exists());

        $desk = User::create(['name' => 'Desk', 'email' => 'desk@church.org', 'password' => 'password1']);
        $this->actingAs($desk)->get('/console/messages')->assertForbidden();
    }

    public function test_staff_write_guides_in_the_console(): void
    {
        $admin = Installer::install(['name' => 'Eliab', 'email' => 'admin@church.org', 'password' => 'secret123', 'church' => 'TEC']);
        $this->actingAs($admin)->get('/console/guides')->assertOk();
        $this->actingAs($admin)->post('/console/guides', ['title' => 'Install SoleXpro', 'category' => 'Getting started', 'product' => 'xpro', 'body' => 'Download it.', 'published' => '1'])->assertRedirect();
        $g = Guide::first();
        $this->actingAs($admin)->put("/console/guides/{$g->id}", ['title' => 'Install SoleXpro on a Mac', 'category' => 'Getting started', 'product' => 'xpro', 'body' => 'Open the dmg.'])->assertRedirect();
        $this->assertFalse($g->fresh()->published);
        $this->assertSame('install-solexpro', $g->fresh()->slug); // links keep working after a rename
        $this->actingAs($admin)->delete("/console/guides/{$g->id}")->assertRedirect('/console/guides');
        $this->assertSame(0, Guide::count());
    }
}
