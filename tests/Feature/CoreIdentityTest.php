<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserCampusAssignment;
use App\Models\UserRole;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_use_ulid_primary_keys(): void
    {
        $user = User::factory()->create();

        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $user->id);
        $this->assertIsString($user->id);
    }

    public function test_user_requires_unique_phone_and_email(): void
    {
        User::factory()->create(['phone' => '01711111111', 'email' => 'a@b.c']);

        $this->expectException(QueryException::class);
        User::factory()->create(['phone' => '01711111111']);
    }

    public function test_seeded_permissions_and_system_roles_exist(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $this->assertGreaterThanOrEqual(20, Permission::count());
        $this->assertTrue(Role::whereNull('institution_id')->where('key', 'super_admin')->exists());
        $this->assertTrue(
            Role::where('key', 'super_admin')
                ->first()
                ->permissions()
                ->where('key', 'users.manage')
                ->exists()
        );
    }

    public function test_super_admin_has_all_permissions_and_user_role_window(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        $this->seed(\Database\Seeders\RoleSeeder::class);

        $user = User::factory()->create();
        $role = Role::where('key', 'super_admin')->firstOrFail();

        UserRole::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
            'ends_on' => now()->addDay()->toDateString(),
        ]);

        $this->assertTrue($user->hasPermission('users.manage'));
        $this->assertTrue($user->hasRole('super_admin'));

        // Expired role window disables permission.
        $user->userRoles()->update(['ends_on' => now()->subDay()->toDateString()]);
        $user->unsetRelation('userRoles');
        $user->flushAuthzCache();
        $this->assertFalse($user->hasPermission('users.manage'));
    }

    public function test_user_campus_assignment_is_unique_per_user_campus(): void
    {
        $institution = Institution::create(['name_en' => 'Inst', 'status' => 'active']);
        $campus = Campus::create([
            'institution_id' => $institution->id,
            'code' => 'MAIN',
            'name_en' => 'Main',
            'type' => 'mixed',
            'status' => 'active',
        ]);
        $user = User::factory()->create(['institution_id' => $institution->id]);

        UserCampusAssignment::create([
            'user_id' => $user->id,
            'campus_id' => $campus->id,
            'access_level' => 'member',
        ]);

        $this->expectException(QueryException::class);
        UserCampusAssignment::create([
            'user_id' => $user->id,
            'campus_id' => $campus->id,
            'access_level' => 'admin',
        ]);
    }

    public function test_audit_log_has_no_updated_at_and_records_actor(): void
    {
        $user = User::factory()->create();

        $log = \App\Models\AuditLog::create([
            'actor_id' => $user->id,
            'action' => 'users.create',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'new_values' => ['phone' => '01700000000'],
        ]);

        $this->assertNotNull($log->created_at);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('audit_logs', 'updated_at'));
    }
}
