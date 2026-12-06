<?php

namespace Tests\Feature;

use App\Mail\LicenseKeyMail;
use App\Models\License;
use App\Models\Release;
use App\Models\Customer;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use App\Support\Installer;
use App\Support\Licensing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render(): void
    {
        Release::create(['product' => 'xpro', 'platform' => 'macos', 'version' => '1.0.0', 'url' => 'https://x.test/a.dmg', 'published' => true]);
        $this->get('/')->assertOk()->assertSee('SOLEDAYO');
        $this->get('/pricing')->assertOk()->assertSee('Download the free trial')->assertSee('Version 1.0.0')->assertSee('Coming soon');
        $this->get('/download/mac')->assertRedirect('https://x.test/a.dmg');
        $this->get('/download/windows')->assertRedirect();
        $this->get('/')->assertSee('Church console');
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
    }

    public function test_register_and_account(): void
    {
        $this->post('/register', ['name' => 'Ada', 'church' => 'Grace Chapel', 'email' => 'ada@x.test', 'password' => 'secret-123', 'password_confirmation' => 'secret-123'])->assertRedirect();
        $this->assertAuthenticated('customer');
        $this->get('/account')->assertOk()->assertSee('no licence yet');
        $this->get('/buy/standard')->assertOk()->assertSee('Payments are not open yet');
    }

    public function test_customers_and_church_staff_are_kept_apart(): void
    {
        $staff = Installer::install(['name' => 'Eliab', 'email' => 'admin@church.org', 'password' => 'secret123', 'church' => 'THE EXPRESSION CHURCH']);
        $this->get('/account')->assertRedirect('/login');
        $this->get('/console/sales')->assertRedirect('/console/login');
        // A customer is not signed in to the church console, and staff are not customers.
        $this->actingAs(Customer::factory()->create(), 'customer')->get('/console/dashboard')->assertRedirect('/console/login');
        $this->post('/logout');
        $this->actingAs($staff, 'web')->get('/account')->assertRedirect('/login');
        $this->post('/login', ['email' => 'admin@church.org', 'password' => 'secret123'])->assertSessionHasErrors('email');
    }

    public function test_console_sales_pages_follow_the_permission(): void
    {
        Mail::fake();
        $admin = Installer::install(['name' => 'Eliab', 'email' => 'admin@church.org', 'password' => 'secret123', 'church' => 'THE EXPRESSION CHURCH']);
        $c = Customer::factory()->create(['email' => 'pastor@x.test']);
        Licensing::create($c, 'pro');
        foreach (['/console/sales', '/console/sales/licences', '/console/sales/payments', '/console/sales/trials', '/console/sales/versions'] as $p) {
            $this->actingAs($admin)->get($p)->assertOk()->assertSee('SOLEDAYO');
        }
        $this->actingAs($admin)->get('/console/dashboard')->assertSee(route('sales.overview'), false);
        $this->actingAs($admin)->post(route('sales.licences.issue'), ['email' => 'pastor@x.test', 'plan' => 'standard', 'note' => 'gift'])->assertRedirect();
        $this->assertSame(2, License::where('customer_id', $c->id)->count());
        Mail::assertSent(LicenseKeyMail::class);
        $this->actingAs($admin)->post(route('sales.versions.add'), ['product' => 'timer', 'platform' => 'windows', 'version' => '1.0.0', 'url' => 'https://x.test/a.exe'])->assertRedirect();
        $this->assertSame('timer', Release::first()->product);

        // Someone without the permission cannot open them.
        $desk = User::create(['name' => 'Desk', 'email' => 'd@church.org', 'password' => 'password1']);
        $role = Role::create(['name' => 'Desk', 'guard_name' => 'web', 'color' => '#4FC3F7']);
        $role->syncPermissions(['users.manage']);
        RoleAssignment::create(['user_id' => $desk->id, 'role_id' => $role->id]);
        $this->actingAs($desk)->get('/console/sales')->assertForbidden();
        $this->actingAs($desk)->get('/console/dashboard')->assertDontSee(route('sales.overview'), false);
    }

    public function test_licence_email_renders(): void
    {
        $l = Licensing::create(Customer::factory()->create(['church' => 'Grace Chapel']), 'standard');
        $html = (new LicenseKeyMail($l))->render();
        $this->assertStringContainsString($l->key, $html);
        $this->assertStringContainsString('Grace Chapel', $html);
    }
}
