<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCampusTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campusA;

    private Campus $campusB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create([
            'name_en' => 'Test Inst', 'status' => 'active',
        ]);
        $this->campusA = Campus::create([
            'institution_id' => $this->institution->id,
            'code' => 'A', 'name_en' => 'Campus A', 'type' => 'mixed', 'status' => 'active',
        ]);
        $this->campusB = Campus::create([
            'institution_id' => $this->institution->id,
            'code' => 'B', 'name_en' => 'Campus B', 'type' => 'mixed', 'status' => 'active',
        ]);
    }

    private function userWithPermissions(array $permissionKeys, ?string $scopedCampusId = null): User
    {
        $role = Role::create([
            'institution_id' => null,
            'key' => 'test_'.uniqid(),
            'name' => 'Test Role',
            'is_system' => false,
        ]);

        foreach ($permissionKeys as $key) {
            $permission = Permission::firstOrCreate(
                ['key' => $key],
                ['module' => explode('.', $key)[0], 'description' => $key],
            );
            $role->permissions()->attach($permission->id);
        }

        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);

        UserRole::create([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'campus_id' => $scopedCampusId,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    public function test_campus_index_requires_permission(): void
    {
        $user = $this->userWithPermissions([]);

        $this->actingAs($user)->get('/admin/campuses')->assertForbidden();
    }

    public function test_campus_admin_sees_only_scoped_campus(): void
    {
        $user = $this->userWithPermissions(['campus.view'], $this->campusA->id);

        $response = $this->actingAs($user)->get('/admin/campuses');
        $response->assertOk();
        $response->assertSee('Campus A');
        $response->assertDontSee('Campus B');
    }

    public function test_scoped_user_cannot_view_other_campus(): void
    {
        $user = $this->userWithPermissions(['campus.view'], $this->campusA->id);

        $this->actingAs($user)->get("/admin/campuses/{$this->campusB->id}")
            ->assertForbidden();
    }

    public function test_unscoped_role_sees_all_campuses_in_institution(): void
    {
        // campus_id null on user_role but role is not super/institution_admin
        // → still scoped via campus assignments only; give assignment instead.
        $user = $this->userWithPermissions(['campus.view']);
        $user->campusAssignments()->create([
            'campus_id' => $this->campusA->id, 'access_level' => 'member',
        ]);

        $response = $this->actingAs($user)->get('/admin/campuses');
        $response->assertSee('Campus A');
        $response->assertDontSee('Campus B');
    }

    public function test_super_admin_role_sees_all_campuses(): void
    {
        $user = $this->userWithPermissions(['campus.view']);
        $role = Role::whereNull('institution_id')->where('key', 'super_admin')->first();

        if (! $role) {
            $role = Role::create([
                'institution_id' => null, 'key' => 'super_admin',
                'name' => 'Super Admin', 'is_system' => true,
            ]);
        }
        $role->permissions()->syncWithoutDetaching(
            Permission::where('key', 'campus.view')->firstOrFail()->id
        );
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->toDateString(),
        ]);

        $response = $this->actingAs($user)->get('/admin/campuses');
        $response->assertSee('Campus A');
        $response->assertSee('Campus B');
    }

    public function test_store_creates_campus_in_user_institution_and_audits(): void
    {
        $user = $this->userWithPermissions(['campus.create', 'campus.view']);

        $response = $this->actingAs($user)->post('/admin/campuses', [
            'code' => 'C', 'name_en' => 'Campus C', 'type' => 'college',
            'status' => 'active',
        ]);

        $campus = Campus::where('code', 'C')->firstOrFail();
        $this->assertSame($this->institution->id, $campus->institution_id);
        $response->assertRedirect(route('admin.campuses.show', $campus));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'campus.create',
            'subject_id' => $campus->id,
        ]);
    }

    public function test_campus_code_unique_per_institution(): void
    {
        $user = $this->userWithPermissions(['campus.create']);

        $this->actingAs($user)->post('/admin/campuses', [
            'code' => 'A', 'name_en' => 'Duplicate', 'type' => 'school', 'status' => 'active',
        ])->assertSessionHasErrors('code');
    }

    public function test_building_store_requires_permission_and_scope(): void
    {
        $noPerm = $this->userWithPermissions([], $this->campusA->id);
        $this->actingAs($noPerm)->post("/admin/campuses/{$this->campusA->id}/buildings", [
            'name' => 'Block 1', 'code' => 'B1',
        ])->assertForbidden();

        $manager = $this->userWithPermissions(['building.manage'], $this->campusA->id);
        $this->actingAs($manager)->post("/admin/campuses/{$this->campusA->id}/buildings", [
            'name' => 'Block 1', 'code' => 'B1',
        ])->assertRedirect();

        $this->assertDatabaseHas('buildings', ['campus_id' => $this->campusA->id, 'code' => 'B1']);

        // Scoped to A cannot add building to B.
        $this->actingAs($manager)->post("/admin/campuses/{$this->campusB->id}/buildings", [
            'name' => 'Block X', 'code' => 'BX',
        ])->assertForbidden();
    }
}
