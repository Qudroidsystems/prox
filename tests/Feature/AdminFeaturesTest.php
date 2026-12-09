<?php

namespace Tests\Feature;

use App\Mail\LicenseKeyMail;
use App\Mail\ReminderMail;
use App\Models\AiUsage;
use App\Models\AuditLog;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\FeedbackReport;
use App\Models\License;
use App\Models\Order;
use App\Models\Role;
use App\Models\Trial;
use App\Models\User;
use App\Support\Installer;
use App\Support\Licensing;
use App\Support\Reminders;
use App\Support\Signer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** The new AI tools and their daily limit, crash reports, discount codes, reminder emails, Insights and the audit log. */
class AdminFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private ?string $admin = null;

    private function as(string $token): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withHeader('Authorization', "Bearer $token");
    }

    private function person(string $name, string $role): string
    {
        $this->admin ??= $this->postJson('/api/prox/setup', ['name' => 'Eliab', 'email' => 'admin@church.org', 'password' => 'secret123', 'church' => 'TEC'])->json('token');
        $email = strtolower($name) . '@church.org';
        $u = $this->as($this->admin)->postJson('/api/prox/users', ['name' => $name, 'email' => $email, 'password' => 'password1'])->assertCreated()->json();
        $this->as($this->admin)->postJson("/api/prox/users/{$u['id']}/roles", ['role_id' => Role::where('name', $role)->value('id')])->assertCreated();
        return $this->postJson('/api/prox/auth/login', ['email' => $email, 'password' => 'password1'])->json('token');
    }

    private static function answer(array $json, int $in = 100, int $out = 50): array
    {
        return ['content' => [['type' => 'text', 'text' => json_encode($json)]], 'usage' => ['input_tokens' => $in, 'output_tokens' => $out]];
    }

    public function test_new_ai_tools_answer_and_are_counted(): void
    {
        $media = $this->person('Tolu', 'Lead Operator');
        $choir = $this->person('Bisi', 'Choir Member');
        config(['services.anthropic.key' => 'test-key', 'services.anthropic.daily_limit' => 5]);
        Http::fake(['api.anthropic.com/*' => Http::sequence()
            ->push(self::answer(['title' => 'Plans of peace', 'big_idea' => 'God has good plans', 'points' => [['heading' => 'God knows', 'ref' => 'Jeremiah 29:11', 'notes' => 'He sees the end'], ['nonsense' => 1]], 'scriptures' => ['Jeremiah 29:11'], 'close' => 'Trust him']))
            ->push(self::answer(['lines' => ['Ọlọrun tobi', '']]))
            ->push(self::answer(['lines' => ['only one']]))
            ->push(self::answer(['language' => 'Greek', 'original' => 'ἀγάπη', 'transliteration' => 'agapē', 'strongs' => 'g26', 'meaning' => 'love', 'explanation' => 'Self-giving love.']))
            ->push(self::answer(['songs' => [['title' => 'way maker', 'why' => 'God makes a way'], ['title' => 'Not In The List', 'why' => 'x']]]))]);

        $this->as($media)->postJson('/api/prox/ai/outline', ['topic' => 'Jeremiah 29:11', 'minutes' => 30])->assertOk()
            ->assertJsonPath('points.0.ref', 'Jeremiah 29:11')->assertJsonCount(1, 'points')->assertJsonPath('close', 'Trust him');
        $this->as($media)->postJson('/api/prox/ai/translate', ['lines' => ['God is great', ''], 'language' => 'Yoruba'])->assertOk()->assertJsonPath('lines.0', 'Ọlọrun tobi');
        $this->as($media)->postJson('/api/prox/ai/translate', ['lines' => ['a', 'b'], 'language' => 'Yoruba'])->assertStatus(502);
        $this->as($media)->postJson('/api/prox/ai/word', ['ref' => 'John 3:16', 'word' => 'loved'])->assertOk()->assertJson(['language' => 'Greek', 'strongs' => 'G26', 'transliteration' => 'agapē']);
        $this->as($media)->postJson('/api/prox/ai/songs', ['theme' => 'God makes a way', 'titles' => ['Way Maker', 'Great Are You Lord']])->assertOk()
            ->assertJsonCount(1, 'songs')->assertJsonPath('songs.0.title', 'Way Maker');
        $this->as($choir)->postJson('/api/prox/ai/word', ['ref' => 'John 3:16', 'word' => 'loved'])->assertStatus(403);

        $this->assertSame(5, AiUsage::count());
        $this->assertSame(150, (int) AiUsage::where('feature', 'outline')->value('input_tokens') + (int) AiUsage::where('feature', 'outline')->value('output_tokens'));
        $this->as($media)->getJson('/api/prox/ai/status')->assertJson(['used_today' => 5, 'daily_limit' => 5]);
        $this->as($media)->postJson('/api/prox/ai/passages', ['text' => 'love'])->assertStatus(429)->assertJson(['error' => 'ai_limit']);
    }

    public function test_apps_send_crash_reports_grouped_by_signature(): void
    {
        $stack = "Null check operator used on a null value\n#0 OutputService.show (package:solexpro/output.dart:120)\n#1 Presenter.next (package:solexpro/presenter.dart:88)";
        $this->postJson('/api/v1/feedback', ['kind' => 'crash', 'version' => '3.5.0', 'platform' => 'windows', 'stack' => $stack])->assertCreated();
        $this->postJson('/api/v1/feedback', ['kind' => 'crash', 'version' => '3.5.1', 'platform' => 'macos', 'stack' => str_replace(['120', '88'], ['121', '90'], $stack)])->assertCreated();
        $this->postJson('/api/v1/feedback', ['kind' => 'idea', 'message' => 'Please add a countdown on the stage display', 'email' => 'a@b.test'])->assertCreated();
        $this->postJson('/api/v1/feedback', ['kind' => 'bug'])->assertStatus(422);
        $this->assertSame(1, FeedbackReport::where('kind', 'crash')->distinct('signature')->count('signature'));

        $admin = Installer::install(['name' => 'Eliab', 'email' => 'admin@church.org', 'password' => 'secret123', 'church' => 'TEC']);
        $this->actingAs($admin)->get('/console/insights')->assertOk()->assertSee('Null check operator')->assertSee('countdown on the stage');
        $crash = FeedbackReport::where('kind', 'crash')->first();
        $this->actingAs($admin)->get("/console/insights/reports/{$crash->id}")->assertOk()->assertSee('reported 2 times');
        $this->actingAs($admin)->post("/console/insights/reports/{$crash->id}", ['status' => 'fixed'])->assertRedirect();
        $this->assertSame(2, FeedbackReport::where('status', 'fixed')->count());
        $this->actingAs($admin)->get('/console/insights?days=7')->assertOk()->assertSee('No open crashes');
    }

    public function test_discount_codes_at_checkout(): void
    {
        Mail::fake();
        config(['xpro.plans.standard.ngn' => 50000, 'xpro.plans.pro.ngn' => 80000, 'services.paystack.active' => false]);
        $admin = Installer::install(['name' => 'Eliab', 'email' => 'admin@church.org', 'password' => 'secret123', 'church' => 'TEC']);
        $this->actingAs($admin)->post('/console/sales/discounts', ['code' => 'partner 100', 'percent_off' => 100, 'plans' => ['standard'], 'max_uses' => 1])->assertRedirect();
        $this->actingAs($admin)->post('/console/sales/discounts', ['code' => 'EASTER25', 'percent_off' => 25])->assertRedirect();
        $this->actingAs($admin)->get('/console/sales/discounts')->assertOk()->assertSee('PARTNER100');

        $c = Customer::factory()->create();
        $this->actingAs($c, 'customer')->get('/buy/standard?coupon=easter25')->assertOk()->assertSee('25% off')->assertSee('₦37,500');
        $this->actingAs($c, 'customer')->get('/buy/standard?coupon=nope')->assertSee('not valid');
        $this->actingAs($c, 'customer')->post('/buy/pro', ['currency' => 'NGN', 'coupon' => 'PARTNER100'])->assertSessionHasErrors('coupon'); // only for Standard

        // 100% off: the licence is made without a payment page, and the code is then used up.
        $this->actingAs($c, 'customer')->post('/buy/standard', ['currency' => 'NGN', 'coupon' => 'partner100'])->assertRedirect('/account');
        $this->assertSame(1, License::where('customer_id', $c->id)->count());
        $this->assertSame(5000000, (int) Order::first()->discount);
        $this->assertSame(1, Coupon::where('code', 'PARTNER100')->value('used'));
        Mail::assertSent(LicenseKeyMail::class);
        $this->actingAs($c, 'customer')->post('/buy/standard', ['currency' => 'NGN', 'coupon' => 'PARTNER100'])->assertSessionHasErrors('coupon');
        $this->assertTrue(AuditLog::where('action', 'coupon.created')->exists());
    }

    public function test_reminder_emails_are_sent_once(): void
    {
        Mail::fake();
        config(['xpro.sign_secret' => Signer::newKeys()[0]]);
        $c = Customer::factory()->create(['email' => 'media@church.test']);
        $soon = Licensing::create($c, 'pro');
        $soon->update(['updates_until' => now()->addDays(6)->toDateString()]);
        $month = Licensing::create($c, 'standard');
        $month->update(['updates_until' => now()->addDays(30)->toDateString()]);
        Licensing::create($c, 'standard'); // a full year left: nothing
        Trial::create(['machine' => 'machine-aaaaaaaaaaaaaaaa', 'product' => 'xpro', 'email' => 'trial@church.test', 'started_at' => now()->subDays(28), 'expires_at' => now()->addDays(2)]);

        $this->assertSame(['updates_30' => 1, 'updates_7' => 1, 'updates_ended' => 0, 'trial_3' => 1], Reminders::send());
        $this->assertSame(['updates_30' => 0, 'updates_7' => 0, 'updates_ended' => 0, 'trial_3' => 0], Reminders::send());
        Mail::assertSent(ReminderMail::class, 3);
        Mail::assertSent(ReminderMail::class, fn ($m) => $m->hasTo('trial@church.test') && str_contains($m->subjectLine, 'trial ends'));
        $this->artisan('xpro:reminders')->assertSuccessful();
    }

    public function test_insights_and_audit_follow_their_permissions(): void
    {
        $admin = Installer::install(['name' => 'Eliab', 'email' => 'admin@church.org', 'password' => 'secret123', 'church' => 'TEC']);
        $this->actingAs($admin)->get('/console/audit')->assertOk();
        $this->actingAs($admin)->get('/console/dashboard')->assertSee(route('insights'), false)->assertSee(route('library.index'), false);
        $desk = User::create(['name' => 'Desk', 'email' => 'desk@church.org', 'password' => 'password1']);
        $this->actingAs($desk)->get('/console/insights')->assertForbidden();
        $this->actingAs($desk)->get('/console/audit')->assertForbidden();
        $this->actingAs($desk)->get('/console/library')->assertForbidden();
    }
}
