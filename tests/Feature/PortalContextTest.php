<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Institution;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PortalContextTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campusA;

    private Campus $campusB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Inst', 'status' => 'active']);
        $this->campusA = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'A',
            'name_en' => 'Campus A', 'type' => 'mixed', 'status' => 'active',
        ]);
        $this->campusB = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'B',
            'name_en' => 'Campus B', 'type' => 'mixed', 'status' => 'active',
        ]);
    }

    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'status' => 'active',
        ], $attributes));
    }

    private function grant(User $user, string $roleKey, array $pivot = []): UserRole
    {
        $role = Role::firstOrCreate(
            ['institution_id' => null, 'key' => $roleKey],
            ['name' => ucfirst(str_replace('_', ' ', $roleKey)), 'is_system' => true],
        );

        return UserRole::create(array_merge([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ], $pivot));
    }

    public function test_login_records_user_session(): void
    {
        $user = $this->makeUser(['email' => 'a@b.c']);

        $this->post('/login', [
            'identifier' => 'a@b.c',
            'password' => 'secret-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('user_sessions', [
            'user_id' => $user->id,
            'revoked_at' => null,
        ]);
    }

    public function test_logout_revokes_user_session(): void
    {
        $user = $this->makeUser(['email' => 'out@t.c']);

        $this->post('/login', [
            'identifier' => 'out@t.c',
            'password' => 'secret-password',
        ]);

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertNotNull(UserSession::where('user_id', $user->id)->latest()->first()?->revoked_at);
    }

    public function test_dashboard_redirects_admin_role_to_admin_portal(): void
    {
        $user = $this->makeUser();
        $this->grant($user, 'institution_admin');

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($user)->get('/admin/dashboard')->assertOk();
    }

    public function test_dashboard_stays_generic_without_portal_role(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_portal_select_lists_active_grants(): void
    {
        $user = $this->makeUser();
        $this->grant($user, 'teacher');
        $this->grant($user, 'parent');
        $this->grant($user, 'student', ['ends_on' => now()->subDay()->toDateString()]);

        $this->actingAs($user)->get('/portal')
            ->assertOk()
            ->assertSee('Teacher')
            ->assertSee('Parent')
            ->assertDontSee('Student');
    }

    public function test_role_switch_sets_context_and_audits(): void
    {
        $user = $this->makeUser();
        $teacher = $this->grant($user, 'teacher', ['campus_id' => $this->campusA->id]);
        $parent = $this->grant($user, 'parent');

        $this->actingAs($user)
            ->post('/portal/switch', ['user_role_id' => $parent->id])
            ->assertRedirect();

        $this->assertEquals($parent->id, session('portal.user_role_id'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.role_switch']);
    }

    public function test_role_switch_rejects_foreign_grant(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $foreign = $this->grant($other, 'teacher');

        $this->actingAs($user)
            ->post('/portal/switch', ['user_role_id' => $foreign->id])
            ->assertForbidden();
    }

    public function test_campus_switch_rejects_unauthorized_campus(): void
    {
        $user = $this->makeUser();
        $this->grant($user, 'teacher', ['campus_id' => $this->campusA->id]);

        $this->actingAs($user)
            ->post('/portal/campus', ['campus_id' => $this->campusB->id])
            ->assertForbidden();
    }

    public function test_campus_switch_accepts_authorized_campus(): void
    {
        $user = $this->makeUser();
        $this->grant($user, 'teacher', ['campus_id' => $this->campusA->id]);

        $this->actingAs($user)
            ->post('/portal/campus', ['campus_id' => $this->campusA->id])
            ->assertRedirect();

        $this->assertEquals($this->campusA->id, session('portal.campus_id'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.campus_switch']);
    }

    public function test_expired_grant_is_not_active(): void
    {
        $user = $this->makeUser();
        $this->grant($user, 'teacher', ['ends_on' => now()->subDay()->toDateString()]);

        $this->assertFalse($user->hasRole('teacher'));
        $this->assertEmpty($user->activeGrants());
    }

    public function test_password_reset_flow(): void
    {
        $user = $this->makeUser(['email' => 'reset@t.c']);

        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => 'reset@t.c'])->assertSessionHas('status');

        $token = Password::createToken($user);

        $this->get('/reset-password/'.$token.'?email=reset@t.c')->assertOk();

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'reset@t.c',
            'password' => 'brand-new-123',
            'password_confirmation' => 'brand-new-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('brand-new-123', $user->fresh()->password));
    }
}
