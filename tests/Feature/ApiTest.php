<?php

namespace Tests\Feature;

use App\Models\Program;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The API the SOLEDAYO apps use: same addresses and answers as the first PHP server. */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function setUpServer(): string
    {
        $r = $this->postJson('/api/prox/setup', ['name' => 'Eliab', 'email' => 'Admin@Church.org', 'password' => 'secret123', 'church' => 'THE EXPRESSION CHURCH']);
        $r->assertCreated()->assertJsonPath('me.user.is_super', true)->assertJsonPath('me.grants.0.permissions.0', '*');
        return $r->json('token');
    }

    private function as(string $token): static
    {
        $this->app['auth']->forgetGuards();
        return $this->withHeader('Authorization', "Bearer $token");
    }

    public function test_health_before_and_after_setup(): void
    {
        $this->getJson('/api/prox/health')->assertOk()->assertJson(['ok' => true, 'installed' => false]);
        $this->setUpServer();
        $this->getJson('/api/prox/health')->assertJson(['installed' => true, 'church' => 'THE EXPRESSION CHURCH']);
        $this->getJson('/api/prox')->assertOk();
        // Only once.
        $this->postJson('/api/prox/setup', ['name' => 'X', 'email' => 'x@x.org', 'password' => 'secret123'])->assertStatus(409)->assertJson(['error' => 'installed']);
        $this->assertSame(6, Role::count(), 'starter roles');
    }

    public function test_sign_in_rules(): void
    {
        $this->setUpServer();
        $this->postJson('/api/prox/auth/login', ['email' => 'admin@church.org', 'password' => 'wrong'])->assertStatus(401)->assertJson(['error' => 'wrong_login']);
        $ok = $this->postJson('/api/prox/auth/login', ['email' => ' ADMIN@church.org ', 'password' => 'secret123', 'device' => 'MacBook']);
        $ok->assertOk()->assertJsonStructure(['token', 'me' => ['user', 'grants', 'roles', 'church', 'server_time']]);
        $this->getJson('/api/prox/me')->assertStatus(401)->assertJson(['error' => 'not_signed_in']);
        $this->as($ok->json('token'))->getJson('/api/prox/me')->assertOk()->assertJsonPath('user.email', 'admin@church.org');
        $this->as($ok->json('token'))->postJson('/api/prox/auth/logout')->assertOk();
        $this->as($ok->json('token'))->getJson('/api/prox/me')->assertStatus(401);
    }

    public function test_wrong_passwords_pause_signing_in(): void
    {
        $this->setUpServer();
        for ($i = 0; $i < 8; $i++) {
            $this->postJson('/api/prox/auth/login', ['email' => 'admin@church.org', 'password' => 'nope'])->assertStatus(401);
        }
        $this->postJson('/api/prox/auth/login', ['email' => 'admin@church.org', 'password' => 'secret123'])->assertStatus(429)->assertJson(['error' => 'too_many_attempts']);
    }

    public function test_people_roles_and_programmes(): void
    {
        $admin = $this->setUpServer();
        $perms = $this->as($admin)->getJson('/api/prox/permissions')->assertOk()->json('groups');
        $this->assertSame('Presenting', $perms[0]['group']);

        $prog = $this->as($admin)->postJson('/api/prox/programs', ['name' => 'Youth Service'])->assertCreated()->json();
        $this->as($admin)->postJson('/api/prox/programs', ['name' => 'Youth Service'])->assertStatus(422);
        $role = $this->as($admin)->postJson('/api/prox/roles', ['name' => 'Youth Media', 'color' => '#3DDC84', 'permissions' => ['live.control', 'bible.show', 'made.up']])
            ->assertCreated()->assertJsonPath('permissions', ['live.control', 'bible.show'])->json();

        $u = $this->as($admin)->postJson('/api/prox/users', ['name' => 'Tunde', 'email' => 'tunde@church.org', 'password' => 'password1', 'department' => 'Media'])
            ->assertCreated()->assertJsonPath('roles', [])->json();
        $this->as($admin)->postJson('/api/prox/users', ['name' => 'Again', 'email' => 'TUNDE@church.org', 'password' => 'password1'])->assertStatus(409);
        $this->as($admin)->postJson('/api/prox/users', ['name' => 'Short', 'email' => 's@church.org', 'password' => 'short'])->assertStatus(422)->assertJson(['error' => 'invalid']);

        // Role for the Youth Service only.
        $this->as($admin)->postJson("/api/prox/users/{$u['id']}/roles", ['role_id' => $role['id'], 'program_id' => $prog['id']])
            ->assertCreated()->assertJsonPath('roles.0.program_name', 'Youth Service');
        $this->as($admin)->postJson("/api/prox/users/{$u['id']}/roles", ['role_id' => $role['id'], 'starts_at' => 200, 'ends_at' => 100])->assertStatus(422)->assertJson(['error' => 'bad_dates']);

        $tunde = $this->postJson('/api/prox/auth/login', ['email' => 'tunde@church.org', 'password' => 'password1'])->assertOk();
        $this->assertSame([['program_id' => $prog['id'], 'permissions' => ['live.control', 'bible.show']]], $tunde->json('me.grants'));
        $t = $tunde->json('token');

        // Not an administrator.
        $this->as($t)->getJson('/api/prox/users')->assertStatus(403)->assertJson(['error' => 'not_allowed']);
        $this->as($t)->getJson('/api/prox/roles')->assertOk();
        $this->as($t)->getJson('/api/prox/programs')->assertOk()->assertJsonPath('programs.0.name', 'Youth Service');

        // A role that ended yesterday does not count.
        $lead = Role::where('name', 'Lead Operator')->first();
        $this->as($admin)->postJson("/api/prox/users/{$u['id']}/roles", ['role_id' => $lead->id, 'starts_at' => now()->subDays(9)->timestamp, 'ends_at' => now()->subDay()->timestamp])->assertCreated();
        $this->as($t)->getJson('/api/prox/me')->assertJsonCount(1, 'grants');

        // Users list carries every assignment (also ended ones), and they can be removed.
        $list = $this->as($admin)->getJson('/api/prox/users')->assertOk()->json('users');
        $tundeRow = collect($list)->firstWhere('email', 'tunde@church.org');
        $this->assertCount(2, $tundeRow['roles']);
        $this->as($admin)->deleteJson('/api/prox/assignments/' . $tundeRow['roles'][0]['id'])->assertOk();

        // Editing a role changes what people may do.
        $this->as($admin)->patchJson("/api/prox/roles/{$role['id']}", ['permissions' => ['users.manage']])->assertOk();
        $this->as($admin)->patchJson("/api/prox/programs/{$prog['id']}", ['active' => false])->assertOk()->assertJsonPath('active', false);
        $this->as($admin)->deleteJson("/api/prox/programs/{$prog['id']}")->assertOk();
        $this->assertSame(0, \App\Models\RoleAssignment::where('program_id', $prog['id'])->count());
    }

    public function test_switching_off_and_passwords(): void
    {
        $admin = $this->setUpServer();
        $u = $this->as($admin)->postJson('/api/prox/users', ['name' => 'Ada', 'email' => 'ada@church.org', 'password' => 'password1'])->json();
        $t = $this->postJson('/api/prox/auth/login', ['email' => 'ada@church.org', 'password' => 'password1'])->json('token');
        $this->as($t)->getJson('/api/prox/me')->assertOk();

        $this->as($admin)->patchJson("/api/prox/users/{$u['id']}", ['active' => false])->assertOk()->assertJsonPath('active', false);
        $this->as($t)->getJson('/api/prox/me')->assertStatus(401);
        $this->postJson('/api/prox/auth/login', ['email' => 'ada@church.org', 'password' => 'password1'])->assertStatus(403)->assertJson(['error' => 'disabled']);

        $this->as($admin)->patchJson("/api/prox/users/{$u['id']}", ['active' => true])->assertOk();
        $t = $this->postJson('/api/prox/auth/login', ['email' => 'ada@church.org', 'password' => 'password1'])->json('token');
        $this->as($admin)->postJson("/api/prox/users/{$u['id']}/password", ['password' => 'newpassword'])->assertOk();
        $this->as($t)->getJson('/api/prox/me')->assertStatus(401);

        // Own password: other devices are signed out, this one stays.
        $a = $this->postJson('/api/prox/auth/login', ['email' => 'ada@church.org', 'password' => 'newpassword'])->json('token');
        $b = $this->postJson('/api/prox/auth/login', ['email' => 'ada@church.org', 'password' => 'newpassword'])->json('token');
        $this->as($a)->postJson('/api/prox/me/password', ['current' => 'wrong', 'password' => 'another123'])->assertStatus(403)->assertJson(['error' => 'wrong_password']);
        $this->as($a)->postJson('/api/prox/me/password', ['current' => 'newpassword', 'password' => 'another123'])->assertOk();
        $this->as($a)->getJson('/api/prox/me')->assertOk();
        $this->as($b)->getJson('/api/prox/me')->assertStatus(401);
    }

    public function test_super_admin_protections(): void
    {
        $admin = $this->setUpServer();
        $me = User::first();
        $this->as($admin)->patchJson("/api/prox/users/{$me->id}", ['active' => false])->assertStatus(409)->assertJson(['error' => 'self']);
        $this->as($admin)->deleteJson("/api/prox/users/{$me->id}")->assertStatus(409);
        $this->as($admin)->patchJson("/api/prox/users/{$me->id}", ['is_super' => false])->assertStatus(409)->assertJson(['error' => 'last_super']);

        // A people-manager (not super) cannot touch the super admin or make one.
        $role = $this->as($admin)->postJson('/api/prox/roles', ['name' => 'Admin Desk', 'permissions' => ['users.manage']])->json();
        $u = $this->as($admin)->postJson('/api/prox/users', ['name' => 'Desk', 'email' => 'desk@church.org', 'password' => 'password1'])->json();
        $this->as($admin)->postJson("/api/prox/users/{$u['id']}/roles", ['role_id' => $role['id']])->assertCreated();
        $desk = $this->postJson('/api/prox/auth/login', ['email' => 'desk@church.org', 'password' => 'password1'])->json('token');
        $this->as($desk)->getJson('/api/prox/users')->assertOk();
        $this->as($desk)->patchJson("/api/prox/users/{$me->id}", ['name' => 'Hacked'])->assertStatus(403);
        $this->as($desk)->postJson('/api/prox/users', ['name' => 'S', 'email' => 's@church.org', 'password' => 'password1', 'is_super' => true])->assertStatus(403);
        $this->as($desk)->postJson('/api/prox/roles', ['name' => 'Nope'])->assertStatus(403);

        // Unknown address.
        $this->as($admin)->getJson('/api/prox/nothing-here')->assertStatus(404)->assertJson(['error' => 'not_found']);
    }
}
