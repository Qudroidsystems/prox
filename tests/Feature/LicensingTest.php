<?php

namespace Tests\Feature;

use App\Mail\LicenseKeyMail;
use App\Models\License;
use App\Models\Order;
use App\Models\Customer;
use App\Support\Licensing;
use App\Support\Signer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LicensingTest extends TestCase
{
    use RefreshDatabase;

    private string $pk;

    protected function setUp(): void
    {
        parent::setUp();
        [$secret, $this->pk] = Signer::newKeys();
        config(['xpro.sign_secret' => $secret, 'services.paystack.mode' => 'sandbox', 'services.paystack.test_secret_key' => 'sk_test_x',
            'xpro.plans.standard.ngn' => 150000, 'xpro.plans.standard.usd' => 120, 'xpro.plans.timer.ngn' => 60000]);
    }

    private const M1 = 'machine-aaaaaaaaaaaaaaaa';
    private const M2 = 'machine-bbbbbbbbbbbbbbbb';
    private const M3 = 'machine-cccccccccccccccc';

    private function license(string $plan = 'standard'): License
    {
        return Licensing::create(Customer::factory()->create(['church' => 'Grace Chapel']), $plan);
    }

    public function test_trial_starts_once_per_computer_and_is_signed(): void
    {
        $a = $this->postJson('/api/v1/trial', ['machine' => self::M1, 'platform' => 'macos'])->assertOk()->json();
        $this->assertSame('trial', $a['kind']);
        $this->assertSame(30, $a['days_left']);
        $p = Signer::verify($a['token'], $this->pk);
        $this->assertSame(['trial', self::M1], [$p['kind'], $p['machine']]);

        $this->travel(10)->days();
        $b = $this->postJson('/api/v1/trial', ['machine' => self::M1])->json();
        $this->assertSame($a['expires_at'], $b['expires_at']);   // reinstalling does not restart the trial
        $this->assertSame(20, $b['days_left']);
    }

    public function test_tampered_token_is_rejected(): void
    {
        $t = $this->postJson('/api/v1/trial', ['machine' => self::M1])->json('token');
        [$body, $sig] = explode('.', $t);
        $json = json_decode(Signer::unb64($body), true);
        $json['expires'] += 86400 * 365;
        $this->assertNull(Signer::verify(Signer::b64(json_encode($json)) . '.' . $sig, $this->pk));
        $this->assertNull(Signer::verify($t, Signer::newKeys()[1]));   // another key
    }

    public function test_activate_counts_seats_and_deactivate_frees_one(): void
    {
        $l = $this->license();
        $key = strtolower(str_replace('-', ' ', $l->key));   // typed loosely
        $r = $this->postJson('/api/v1/activate', ['key' => $key, 'machine' => self::M1, 'name' => 'Media iMac'])->assertOk()->json();
        $this->assertSame(['license', 'Grace Chapel', 2, 1], [$r['kind'], $r['licensee'], $r['seats'], $r['in_use']]);
        $p = Signer::verify($r['token'], $this->pk);
        $this->assertSame([$l->key, self::M1, 'license'], [$p['key'], $p['machine'], $p['kind']]);
        $this->assertGreaterThan($p['check_by'], $p['valid_until']);

        $this->postJson('/api/v1/activate', ['key' => $l->key, 'machine' => self::M1])->assertOk()->assertJson(['in_use' => 1]); // same computer again
        $this->postJson('/api/v1/activate', ['key' => $l->key, 'machine' => self::M2])->assertOk()->assertJson(['in_use' => 2]);
        $this->postJson('/api/v1/activate', ['key' => $l->key, 'machine' => self::M3])->assertStatus(409)->assertJson(['error' => 'seats_full']);

        $this->postJson('/api/v1/deactivate', ['key' => $l->key, 'machine' => self::M2])->assertOk();
        $this->postJson('/api/v1/activate', ['key' => $l->key, 'machine' => self::M3])->assertOk();
    }

    public function test_unknown_and_revoked_keys(): void
    {
        $this->postJson('/api/v1/activate', ['key' => 'AAAA-BBBB-CCCC-DDDD', 'machine' => self::M1])->assertNotFound()->assertJson(['error' => 'unknown_key']);
        $l = $this->license();
        $l->update(['status' => 'revoked']);
        $this->postJson('/api/v1/activate', ['key' => $l->key, 'machine' => self::M1])->assertForbidden()->assertJson(['error' => 'license_revoked']);
    }

    public function test_check_renews_and_says_when_removed(): void
    {
        $l = $this->license();
        $this->postJson('/api/v1/activate', ['key' => $l->key, 'machine' => self::M1])->assertOk();
        $this->postJson('/api/v1/check', ['key' => $l->key, 'machine' => self::M1, 'version' => '1.0.1'])->assertOk()->assertJson(['kind' => 'license']);
        $this->assertSame('1.0.1', $l->activations()->first()->app_version);

        $l->activations()->update(['deactivated_at' => now()]);   // removed on the website
        $this->postJson('/api/v1/check', ['key' => $l->key, 'machine' => self::M1])->assertStatus(410)->assertJson(['kind' => 'deactivated']);
    }

    public function test_api_says_not_ready_without_a_signing_key(): void
    {
        config(['xpro.sign_secret' => null]);
        $this->postJson('/api/v1/trial', ['machine' => self::M1])->assertStatus(503)->assertJson(['error' => 'not_ready']);
    }

    public function test_bad_machine_id_is_refused(): void
    {
        $this->postJson('/api/v1/trial', ['machine' => 'short'])->assertStatus(422);
    }

    public function test_latest_release(): void
    {
        \App\Models\Release::create(['product' => 'xpro', 'platform' => 'macos', 'version' => '1.0.0', 'url' => 'https://x.test/a.dmg', 'published' => true]);
        \App\Models\Release::create(['product' => 'xpro', 'platform' => 'macos', 'version' => '1.2.0', 'url' => 'https://x.test/b.dmg', 'published' => true]);
        \App\Models\Release::create(['product' => 'xpro', 'platform' => 'macos', 'version' => '1.3.0', 'url' => 'https://x.test/c.dmg', 'published' => false]);
        $this->getJson('/api/v1/releases/latest?platform=macos')->assertOk()->assertJson(['version' => '1.2.0']);
    }

    public function test_paystack_purchase_makes_a_licence_once(): void
    {
        Mail::fake();
        $u = Customer::factory()->create();
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc', 'access_code' => 'abc']]),
            'api.paystack.co/transaction/verify/*' => fn ($req) => Http::response(['status' => true, 'data' => ['status' => 'success', 'amount' => 15000000, 'currency' => 'NGN']]),
        ]);
        $this->actingAs($u, 'customer')->post('/buy/standard', ['currency' => 'NGN'])->assertRedirect('https://checkout.paystack.com/abc');
        $order = Order::first();
        $this->assertSame(15000000, (int) $order->amount);

        $this->actingAs($u, 'customer')->get('/paystack/callback?reference=' . $order->reference)->assertRedirect(route('site.account'));
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $order->reference]]);
        $this->call('POST', '/paystack/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_x')], $body)->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(1, License::count());
        Mail::assertSent(LicenseKeyMail::class, 1);
        $this->actingAs($u, 'customer')->get('/account')->assertOk()->assertSee(License::first()->key);
    }

    public function test_wrong_amount_is_not_accepted(): void
    {
        $u = Customer::factory()->create();
        $o = Order::create(['customer_id' => $u->id, 'plan' => 'standard', 'currency' => 'NGN', 'amount' => 15000000, 'reference' => 'XPRO-T-1']);
        Http::fake(['api.paystack.co/*' => Http::response(['status' => true, 'data' => ['status' => 'success', 'amount' => 100, 'currency' => 'NGN']])]);
        $this->actingAs($u, 'customer')->get('/paystack/callback?reference=XPRO-T-1');
        $this->assertSame('failed', $o->fresh()->status);
        $this->assertSame(0, License::count());
    }

    public function test_webhook_with_bad_signature_is_refused(): void
    {
        $this->call('POST', '/paystack/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => 'nope'], '{"event":"charge.success"}')->assertStatus(401);
    }

    public function test_renewal_extends_updates(): void
    {
        Mail::fake();
        $l = $this->license();
        $before = $l->updates_until->copy();
        config(['xpro.plans.renewal.ngn' => 40000]);
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/r', 'access_code' => 'r']]),
            'api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => ['status' => 'success', 'amount' => 4000000, 'currency' => 'NGN']]),
        ]);
        $this->actingAs($l->customer, 'customer')->post('/buy/renewal', ['currency' => 'NGN', 'license_id' => $l->id])->assertRedirect();
        $this->actingAs($l->customer, 'customer')->get('/paystack/callback?reference=' . Order::first()->reference);
        $this->assertTrue($l->fresh()->updates_until->gt($before->addDays(300)));
        $this->assertSame(1, License::count());
    }

    public function test_customer_removes_a_computer(): void
    {
        $l = $this->license();
        $this->postJson('/api/v1/activate', ['key' => $l->key, 'machine' => self::M1])->assertOk();
        $a = $l->activations()->first();
        $this->actingAs(Customer::factory()->create(), 'customer')->delete(route('site.account.computer', $a))->assertForbidden();
        $this->actingAs($l->customer, 'customer')->delete(route('site.account.computer', $a))->assertRedirect();
        $this->assertNotNull($a->fresh()->deactivated_at);
    }

    public function test_the_timer_is_a_separate_product(): void
    {
        // Its own trial: trying the timer does not use up the Xpro trial on the same computer.
        $x = $this->postJson('/api/v1/trial', ['machine' => self::M1])->assertOk()->json('token');
        $this->travel(40)->days();
        $t = $this->postJson('/api/v1/trial', ['machine' => self::M1, 'product' => 'timer'])->assertOk()->json();
        $this->assertSame(30, $t['days_left']);
        $this->assertSame('timer', Signer::verify($t['token'], $this->pk)['product']);
        $this->assertSame('xpro', Signer::verify($x, $this->pk)['product']);
        $this->assertSame(0, $this->postJson('/api/v1/trial', ['machine' => self::M1])->json('days_left'));

        // Timer keys start SDYX and only work in the timer; Xpro keys only in Xpro.
        $timer = $this->license('timer');
        $xpro = $this->license('standard');
        $this->assertStringStartsWith('SDYX-', $timer->key);
        $this->assertSame(2, $timer->seats);
        $this->postJson('/api/v1/activate', ['key' => $timer->key, 'machine' => self::M1])->assertStatus(409)->assertJson(['error' => 'wrong_product']);
        $this->postJson('/api/v1/activate', ['key' => $xpro->key, 'machine' => self::M1, 'product' => 'timer'])->assertStatus(409)->assertJson(['error' => 'wrong_product']);
        $r = $this->postJson('/api/v1/activate', ['key' => strtolower($timer->key), 'machine' => self::M1, 'product' => 'timer'])->assertOk()->json();
        $this->assertSame('timer', Signer::verify($r['token'], $this->pk)['product']);
        $this->postJson('/api/v1/check', ['key' => $timer->key, 'machine' => self::M1, 'product' => 'timer'])->assertOk();
    }

    public function test_buying_the_timer_and_its_downloads(): void
    {
        Mail::fake();
        $u = Customer::factory()->create();
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/t', 'access_code' => 't']]),
            'api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => ['status' => 'success', 'amount' => 6000000, 'currency' => 'NGN']]),
        ]);
        $this->actingAs($u, 'customer')->get('/buy/timer')->assertOk()->assertSee('Buy SOLEDAYO X');
        $this->actingAs($u, 'customer')->post('/buy/timer', ['currency' => 'NGN'])->assertRedirect('https://checkout.paystack.com/t');
        $this->actingAs($u, 'customer')->get('/paystack/callback?reference=' . Order::first()->reference);
        $l = License::first();
        $this->assertSame('timer', $l->product);
        Mail::assertSent(LicenseKeyMail::class, fn ($m) => $m->envelope()->subject === 'Your SOLEDAYO X licence key');
        $this->actingAs($u, 'customer')->get('/account')->assertSee($l->key)->assertSee('SOLEDAYO X')->assertSee('/buy/timer_renewal', false);

        \App\Models\Release::create(['product' => 'timer', 'platform' => 'macos', 'version' => '2.1.0', 'url' => 'https://x.test/t.dmg', 'published' => true]);
        \App\Models\Release::create(['product' => 'xpro', 'platform' => 'macos', 'version' => '1.0.0', 'url' => 'https://x.test/x.dmg', 'published' => true]);
        $this->get('/soledayo-x/download/mac')->assertRedirect('https://x.test/t.dmg');
        $this->get('/download/mac')->assertRedirect('https://x.test/x.dmg');
        $this->getJson('/api/v1/releases/latest?platform=macos&product=timer')->assertJson(['version' => '2.1.0']);
        $this->getJson('/api/v1/releases/latest?platform=macos')->assertJson(['version' => '1.0.0']);
        $this->get('/soledayo-x')->assertOk()->assertSee('SOLEDAYO X keeps every service on time')->assertSee('Version 2.1.0')->assertSee('₦60,000');
        $this->get('/pricing')->assertOk()->assertDontSee('₦60,000');
    }

    public function test_paystack_settings_work_like_the_other_portals(): void
    {
        config(['services.paystack' => ['active' => true, 'mode' => 'sandbox', 'secret_key' => 'sk_live_real', 'test_secret_key' => null]]);
        $this->assertFalse(\App\Support\Paystack::enabled());        // test mode never uses a live key
        config(['services.paystack.secret_key' => 'sk_test_abc']);
        $this->assertSame('sk_test_abc', \App\Support\Paystack::secret());
        config(['services.paystack.mode' => 'live', 'services.paystack.live_secret_key' => 'sk_live_main']);
        $this->assertSame('sk_live_main', \App\Support\Paystack::secret());
        config(['services.paystack.active' => 'false']);
        $this->assertFalse(\App\Support\Paystack::enabled());
        $this->assertStringContainsString('PAYSTACK_ACTIVE', \App\Support\Paystack::problem());
    }
}
