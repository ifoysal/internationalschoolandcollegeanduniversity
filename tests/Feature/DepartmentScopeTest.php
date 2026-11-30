<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Department;
use App\Models\Institution;
use App\Models\Role;
use App\Models\User;
use App\Models\UserDepartmentAssignment;
use App\Models\UserRole;
use App\Services\DepartmentScopeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DepartmentScopeTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    private Department $deptA;

    private Department $deptB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Inst', 'status' => 'active']);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'A',
            'name_en' => 'Campus A', 'type' => 'mixed', 'status' => 'active',
        ]);
        $this->deptA = Department::create([
            'campus_id' => $this->campus->id, 'code' => 'CSE', 'name_en' => 'CSE',
        ]);
        $this->deptB = Department::create([
            'campus_id' => $this->campus->id, 'code' => 'EEE', 'name_en' => 'EEE',
        ]);
    }

    private function makeUser(): User
    {
        return User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'status' => 'active',
        ]);
    }

    private function role(string $key): Role
    {
        return Role::firstOrCreate(
            ['institution_id' => null, 'key' => $key],
            ['name' => ucfirst($key), 'is_system' => true],
        );
    }

    public function test_unrestricted_admin_has_null_department_scope(): void
    {
        $user = $this->makeUser();
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $this->role('institution_admin')->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        $this->assertNull(app(DepartmentScopeService::class)->departmentIdsFor($user));
        $this->assertTrue(app(DepartmentScopeService::class)->canAccess($user, $this->deptA->id));
    }

    public function test_explicit_department_grant_limits_scope(): void
    {
        $user = $this->makeUser();
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $this->role('hod')->id,
            'department_id' => $this->deptA->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        $scope = app(DepartmentScopeService::class);
        $this->assertSame([$this->deptA->id], $scope->departmentIdsFor($user));
        $this->assertTrue($scope->canAccess($user, $this->deptA->id));
        $this->assertFalse($scope->canAccess($user, $this->deptB->id));
    }

    public function test_department_assignment_with_window(): void
    {
        $user = $this->makeUser();
        UserDepartmentAssignment::create([
            'user_id' => $user->id, 'department_id' => $this->deptB->id,
            'access_level' => 'member',
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        $scope = app(DepartmentScopeService::class);
        $this->assertSame([$this->deptB->id], $scope->departmentIdsFor($user));

        // Expired assignment no longer grants scope.
        $user->departmentAssignments()->update(['ends_on' => now()->subDay()->toDateString()]);
        $user->unsetRelation('departmentAssignments');
        $user->unsetRelation('userRoles');

        // No campus access either → empty scope.
        $this->assertSame([], $scope->departmentIdsFor($user->fresh() ?? $user));
    }

    public function test_campus_scope_inherits_all_departments_in_campus(): void
    {
        $user = $this->makeUser();
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $this->role('campus_admin')->id,
            'campus_id' => $this->campus->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        $ids = app(DepartmentScopeService::class)->departmentIdsFor($user);
        sort($ids);
        $expected = [$this->deptA->id, $this->deptB->id];
        sort($expected);
        $this->assertSame($expected, $ids);
    }

    public function test_user_without_any_scope_has_no_department_access(): void
    {
        $user = $this->makeUser();

        $this->assertSame([], app(DepartmentScopeService::class)->departmentIdsFor($user));
        $this->assertFalse(app(DepartmentScopeService::class)->canAccess($user, $this->deptA->id));
    }

    public function test_portal_context_prefers_session_department_within_scope(): void
    {
        $user = $this->makeUser();
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $this->role('hod')->id,
            'department_id' => $this->deptA->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        $service = app(\App\Services\PortalContextService::class);
        $ctx = $service->resolve($user, null, null, $this->deptA->id);
        $this->assertSame($this->deptA->id, $ctx['department_id']);

        // Out-of-scope session value is rejected in favor of grant dept.
        $ctx = $service->resolve($user, null, null, $this->deptB->id);
        $this->assertSame($this->deptA->id, $ctx['department_id']);
    }
}
