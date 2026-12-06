<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use App\Support\Installer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The website: setup, signing in, and the pages for people, roles, permissions and programmes. */
class WebTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_visit_goes_to_setup_then_setup_closes(): void
    {
        $this->get('/console')->assertRedirect('/console/install');
        $this->get('/console/login')->assertRedirect('/console/install');
        $this->get('/console/install')->assertOk()->assertSee('Create the super admin');
        $this->post('/console/install', ['church' => 'THE EXPRESSION CHURCH', 'name' => 'Eliab', 'email' => 'admin@church.org', 'password' => 'secret123', 'password_confirmation' => 'secret123'])
            ->assertRedirect('/console/dashboard');
        $this->assertAuthenticated();
        $this->get('/console/install')->assertRedirect('/console/login');
        $this->assertTrue(User::first()->is_super);
    }

    private function admin(): User
    {
        return Installer::install(['name' => 'Eliab', 'email' => 'admin@church.org', 'password' => 'secret123', 'church' => 'THE EXPRESSION CHURCH']);
    }

    public function test_sign_in_page_and_switched_off_accounts(): void
    {
        $this->admin();
        $this->get('/console/login')->assertOk()->assertSee('THE EXPRESSION CHURCH');
        $off = User::create(['name' => 'Off', 'email' => 'off@church.org', 'password' => 'password1', 'active' => false]);
        $this->post('/console/login', ['email' => 'off@church.org', 'password' => 'password1'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/console/login', ['email' => 'ADMIN@church.org', 'password' => 'secret123'])->assertRedirect('/console/dashboard');
    }

    public function test_every_page_opens_for_the_super_admin(): void
    {
        $admin = $this->admin();
        $role = Role::first();
        Program::create(['name' => 'Sunday Service']);
        $u = User::create(['name' => 'Tunde Ade', 'email' => 't@church.org', 'password' => 'password1', 'department' => 'Media']);
        RoleAssignment::create(['user_id' => $u->id, 'role_id' => $role->id, 'ends_at' => now()->addDays(3)]);
        $this->actingAs($admin);
        foreach (['/console/dashboard', '/console/people', '/console/people?q=tunde', '/console/roles', "/console/roles/{$role->id}", '/console/permissions', '/console/programmes', '/console/settings', '/console/account'] as $url) {
            $this->get($url)->assertOk()->assertSee('SOLEDAYO', false);
        }
        $this->get('/console/people')->assertSee('Tunde Ade')->assertSee($role->name);
        $this->get('/console/dashboard')->assertSee('Roles ending in the next 2 weeks');
    }

    public function test_pages_follow_the_role(): void
    {
        $this->admin();
        $role = Role::create(['name' => 'Desk', 'guard_name' => 'web', 'color' => '#4FC3F7']);
        $role->syncPermissions(['users.manage']);
        $u = User::create(['name' => 'Desk Person', 'email' => 'd@church.org', 'password' => 'password1']);
        $this->actingAs($u);
        $this->get('/console/people')->assertForbidden();      // no role yet
        $this->get('/console/dashboard')->assertOk()->assertDontSee('href="' . route('roles.index') . '"', false);

        RoleAssignment::create(['user_id' => $u->id, 'role_id' => $role->id]);
        $u->forgetGrants();
        $this->get('/console/people')->assertOk();
        $this->get('/console/roles')->assertForbidden();

        // A programme-only role does not open the website pages.
        RoleAssignment::query()->delete();
        $p = Program::create(['name' => 'Youth Service']);
        RoleAssignment::create(['user_id' => $u->id, 'role_id' => $role->id, 'program_id' => $p->id]);
        $u->forgetGrants();
        $this->get('/console/people')->assertForbidden();
    }

    public function test_managing_people_roles_and_programmes(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $this->post('/console/programmes', ['name' => 'Midweek Service'])->assertRedirect();
        $prog = Program::where('name', 'Midweek Service')->firstOrFail();
        $this->post('/console/roles', ['name' => 'Projection Team', 'color' => '#ff6b5e', 'permissions' => ['live.control', 'nope']])->assertRedirect();
        $role = Role::where('name', 'Projection Team')->firstOrFail();
        $this->assertSame(['live.control'], $role->permissions->pluck('name')->all());
        $this->assertSame('#FF6B5E', $role->color);

        $this->post('/console/people', ['name' => 'Kemi', 'email' => 'kemi@church.org', 'password' => 'password1', 'role_id' => $role->id])->assertRedirect();
        $kemi = User::where('email', 'kemi@church.org')->firstOrFail();
        $this->assertTrue($kemi->canProx('live.control'));

        $this->post("/console/people/{$kemi->id}/roles", ['role_id' => $role->id, 'program_id' => $prog->id, 'starts_at' => now()->addDay()->toDateString(), 'ends_at' => now()->addDays(5)->toDateString()])->assertRedirect();
        $this->assertSame(2, $kemi->assignments()->count());
        $this->put("/console/roles/{$role->id}", ['name' => 'Projection Team', 'permissions' => ['bible.show']])->assertRedirect();
        $this->assertTrue($kemi->fresh()->canProx('bible.show'));

        $this->post("/console/people/{$kemi->id}/toggle")->assertRedirect();
        $this->assertFalse($kemi->fresh()->active);
        $this->post("/console/people/{$admin->id}/toggle")->assertSessionHas('error');
        $this->put("/console/people/{$kemi->id}/password", ['password' => 'brandnew1'])->assertRedirect();
        $this->delete("/console/people/{$kemi->id}")->assertRedirect();
        $this->assertNull(User::find($kemi->id));

        $this->put('/console/settings', ['church_name' => 'The Expression Church, Ikeja'])->assertRedirect();
        $this->get('/console/dashboard')->assertSee('The Expression Church, Ikeja');
        $this->put('/console/account/password', ['current' => 'secret123', 'password' => 'newsecret1', 'password_confirmation' => 'newsecret1'])->assertSessionHasNoErrors();
    }
}
