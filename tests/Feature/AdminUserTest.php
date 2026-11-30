<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserCampusAssignment;
use App\Models\UserProfile;
use App\Models\UserRole;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserTest extends TestCase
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

    private function admin(array $permissions, ?string $scopedCampusId = null): User
    {
        // Unscoped admins get the institution_admin system role (unrestricted);
        // scoped admins get a custom role limited to one campus.
        $role = $scopedCampusId === null
            ? Role::firstOrCreate(
                ['institution_id' => null, 'key' => 'institution_admin'],
                ['name' => 'Institution Admin', 'is_system' => true],
            )
            : Role::create([
                'institution_id' => null, 'key' => 'r_'.uniqid(),
                'name' => 'Scoped Role', 'is_system' => false,
            ]);

        foreach ($permissions as $key) {
            $perm = Permission::firstOrCreate(['key' => $key], ['module' => explode('.', $key)[0]]);
            $role->permissions()->syncWithoutDetaching($perm->id);
        }

        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'campus_id' => $scopedCampusId, 'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function targetUser(?string $campusId = null): User
    {
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('password'),
        ]);
        UserProfile::create([
            'user_id' => $user->id, 'full_name_en' => 'Target User',
        ]);
        if ($campusId) {
            UserCampusAssignment::create([
                'user_id' => $user->id, 'campus_id' => $campusId, 'access_level' => 'member',
            ]);
        }

        return $user;
    }

    public function test_users_index_requires_permission(): void
    {
        $this->actingAs($this->targetUser())->get('/admin/users')->assertForbidden();
    }

    public function test_create_user_with_profile_role_and_campus(): void
    {
        $admin = $this->admin(['users.view', 'users.create'], null);
        $teacherRole = Role::create([
            'institution_id' => $this->institution->id, 'key' => 'teacher',
            'name' => 'Teacher', 'is_system' => false,
        ]);

        $response = $this->actingAs($admin)->post('/admin/users', [
            'phone' => '01811111111',
            'email' => 'new@teacher.test',
            'password' => 'password123',
            'full_name_en' => 'New Teacher',
            'full_name_bn' => 'নতুন শিক্ষক',
            'gender' => 'male',
            'status' => 'active',
            'role_ids' => [$teacherRole->id],
            'campus_ids' => [$this->campusA->id],
            'campus_access_level' => 'member',
        ]);

        $user = User::where('email', 'new@teacher.test')->firstOrFail();
        $response->assertRedirect(route('admin.users.show', $user));

        $this->assertSame($this->institution->id, $user->institution_id);
        $this->assertTrue($user->must_change_password);
        $this->assertSame('New Teacher', $user->profile->full_name_en);
        $this->assertTrue($user->roles()->where('roles.id', $teacherRole->id)->exists());
        $this->assertDatabaseHas('user_campus_assignments', [
            'user_id' => $user->id, 'campus_id' => $this->campusA->id,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'users.create', 'subject_id' => $user->id]);
    }

    public function test_update_user_changes_status_and_password_flag(): void
    {
        $admin = $this->admin(['users.view', 'users.update'], null);
        $target = $this->targetUser($this->campusA->id);

        $this->actingAs($admin)->put("/admin/users/{$target->id}", [
            'phone' => $target->phone,
            'email' => $target->email,
            'password' => 'newpass123',
            'full_name_en' => 'Renamed User',
            'status' => 'suspended',
        ])->assertRedirect(route('admin.users.show', $target));

        $fresh = $target->fresh();
        $this->assertSame('suspended', $fresh->status);
        $this->assertTrue($fresh->must_change_password);
        $this->assertSame('Renamed User', $fresh->profile->full_name_en);
    }

    public function test_scoped_admin_cannot_manage_user_outside_scope(): void
    {
        $scopedAdmin = $this->admin(['users.view', 'users.update'], $this->campusA->id);
        $outsideUser = $this->targetUser($this->campusB->id);

        $this->actingAs($scopedAdmin)->get("/admin/users/{$outsideUser->id}")->assertForbidden();
        $this->actingAs($scopedAdmin)->put("/admin/users/{$outsideUser->id}", [
            'phone' => $outsideUser->phone, 'email' => $outsideUser->email,
            'full_name_en' => 'X', 'status' => 'active',
        ])->assertForbidden();
    }

    public function test_scoped_admin_sees_only_users_in_their_campuses(): void
    {
        $scopedAdmin = $this->admin(['users.view'], $this->campusA->id);
        $inScope = $this->targetUser($this->campusA->id);
        $inScope->profile->update(['full_name_en' => 'In Scope Person']);
        $outScope = $this->targetUser($this->campusB->id);
        $outScope->profile->update(['full_name_en' => 'Out Scope Person']);

        $response = $this->actingAs($scopedAdmin)->get('/admin/users');
        $response->assertOk();
        $response->assertSee('In Scope Person');
        $response->assertDontSee('Out Scope Person');
    }

    public function test_admin_cannot_edit_own_account_via_user_management(): void
    {
        $admin = $this->admin(['users.view', 'users.update'], null);

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'phone' => $admin->phone, 'email' => $admin->email,
            'full_name_en' => 'Self Edit', 'status' => 'active',
        ])->assertForbidden();
    }

    public function test_users_from_other_institution_are_invisible(): void
    {
        $admin = $this->admin(['users.view'], null);
        $other = Institution::create(['name_en' => 'Other', 'status' => 'active']);
        $outsider = User::factory()->create(['institution_id' => $other->id]);

        // Scoped out at the query layer — 404 rather than 403 so the
        // existence of foreign-institution records is not confirmed.
        $this->actingAs($admin)->get("/admin/users/{$outsider->id}")->assertNotFound();
        $this->actingAs($admin)->get('/admin/users')->assertDontSee($outsider->email);
    }

    private function sessionFor(User $user, string $sid = 'sid-1'): UserSession
    {
        return UserSession::create([
            'user_id' => $user->id,
            'session_id' => $sid,
            'login_token' => 'tok-'.$sid,
            'ip' => '127.0.0.1',
            'device_name' => 'Windows',
            'last_activity_at' => now(),
        ]);
    }

    public function test_admin_can_revoke_single_user_session(): void
    {
        $admin = $this->admin(['users.view', 'users.manage'], null);
        $target = $this->targetUser();
        $session = $this->sessionFor($target);

        $this->actingAs($admin)
            ->post("/admin/users/{$target->id}/sessions/{$session->id}/revoke")
            ->assertRedirect();

        $this->assertNotNull($session->fresh()->revoked_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'users.session_revoked', 'subject_id' => $target->id,
        ]);
    }

    public function test_admin_can_revoke_all_user_sessions(): void
    {
        $admin = $this->admin(['users.view', 'users.manage'], null);
        $target = $this->targetUser();
        $this->sessionFor($target, 'sid-1');
        $this->sessionFor($target, 'sid-2');

        $this->actingAs($admin)
            ->post("/admin/users/{$target->id}/sessions/revoke-all")
            ->assertRedirect();

        $this->assertSame(2, $target->sessions()->whereNotNull('revoked_at')->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'users.sessions_revoked_all', 'subject_id' => $target->id,
        ]);
    }

    public function test_session_revocation_requires_manage_permission(): void
    {
        $viewer = $this->admin(['users.view'], null);
        $target = $this->targetUser();
        $session = $this->sessionFor($target);

        $this->actingAs($viewer)
            ->post("/admin/users/{$target->id}/sessions/{$session->id}/revoke")
            ->assertForbidden();

        $this->assertNull($session->fresh()->revoked_at);
    }

    public function test_cannot_revoke_session_belonging_to_another_user(): void
    {
        $admin = $this->admin(['users.view', 'users.manage'], null);
        $target = $this->targetUser();
        $other = $this->targetUser();
        $session = $this->sessionFor($other);

        $this->actingAs($admin)
            ->post("/admin/users/{$target->id}/sessions/{$session->id}/revoke")
            ->assertNotFound();

        $this->assertNull($session->fresh()->revoked_at);
    }
}
