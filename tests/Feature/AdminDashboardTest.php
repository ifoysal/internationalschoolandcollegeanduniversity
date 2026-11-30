<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Campus;
use App\Models\EducationLevel;
use App\Models\Employee;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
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

    private function userWithPermissions(array $permissionKeys, ?string $scopedCampusId = null, string $roleKey = 'test_role'): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => $roleKey.uniqid(),
            'name' => 'Test Role', 'is_system' => false,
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
            'status' => 'active',
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'campus_id' => $scopedCampusId,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function adminUser(): User
    {
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'status' => 'active',
        ]);
        $role = Role::firstOrCreate(
            ['institution_id' => null, 'key' => 'institution_admin'],
            ['name' => 'Institution Admin', 'is_system' => true],
        );
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function seedStudentOnCampus(Campus $campus, string $studentNo): void
    {
        $year = AcademicYear::firstOrCreate(
            ['institution_id' => $this->institution->id, 'name' => '2026'],
            ['starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open'],
        );
        $level = EducationLevel::firstOrCreate(
            ['code' => 'secondary'],
            ['name_en' => 'Secondary', 'category' => 'secondary'],
        );
        $program = Program::firstOrCreate(
            ['campus_id' => $campus->id, 'code' => 'PROG-'.$campus->code],
            ['education_level_id' => $level->id, 'name_en' => 'Program '.$campus->code, 'status' => 'active'],
        );
        $class = SchoolClass::firstOrCreate(
            ['campus_id' => $campus->id, 'program_id' => $program->id, 'name_en' => 'Class '.$campus->code],
            ['education_level_id' => $level->id, 'sequence' => 1],
        );
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'student_no' => $studentNo, 'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $campus->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'active',
            'started_on' => '2026-01-10',
        ]);
    }

    private function seedAnnouncement(Campus $campus, string $slug): void
    {
        Announcement::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $campus->id,
            'title' => 'Notice '.$slug, 'slug' => $slug, 'body' => 'Body',
            'status' => 'published', 'published_at' => now(),
        ]);
    }

    public function test_admin_dashboard_renders_kpis_and_widgets(): void
    {
        $this->seedStudentOnCampus($this->campusA, 'STU-1');
        Employee::create(['campus_id' => $this->campusA->id, 'employee_no' => 'EMP-1', 'status' => 'active']);
        $this->seedAnnouncement($this->campusA, 'notice-a');

        $user = $this->adminUser();

        $response = $this->actingAs($user)->get(route('admin.dashboard'));
        $response->assertOk();

        $dashboard = $response->viewData('dashboard');
        $kpis = collect($dashboard['kpis'])->keyBy('label');

        $this->assertSame(2, $kpis['portal.dashboard.kpi.campuses']['value']);
        $this->assertSame(1, $kpis['portal.dashboard.kpi.active_students']['value']);
        $this->assertSame(1, $kpis['portal.dashboard.kpi.employees']['value']);
        $this->assertSame(1, $kpis['portal.dashboard.kpi.announcements']['value']);
        $this->assertArrayHasKey('activity', $dashboard);
        $this->assertArrayHasKey('quickActions', $dashboard);
    }

    public function test_campus_scoped_admin_sees_only_own_campus_counts(): void
    {
        $this->seedStudentOnCampus($this->campusA, 'STU-A');
        $this->seedStudentOnCampus($this->campusB, 'STU-B');
        Employee::create(['campus_id' => $this->campusA->id, 'employee_no' => 'EMP-A', 'status' => 'active']);
        Employee::create(['campus_id' => $this->campusB->id, 'employee_no' => 'EMP-B', 'status' => 'active']);
        $this->seedAnnouncement($this->campusA, 'notice-a');
        $this->seedAnnouncement($this->campusB, 'notice-b');

        $user = $this->userWithPermissions(
            ['campus.view', 'students.view', 'employees.view', 'announcements.view'],
            $this->campusA->id,
        );

        $response = $this->actingAs($user)->get(route('admin.dashboard'));
        $response->assertOk();

        $kpis = collect($response->viewData('dashboard')['kpis'])->keyBy('label');

        $this->assertSame(1, $kpis['portal.dashboard.kpi.campuses']['value']);
        $this->assertSame(1, $kpis['portal.dashboard.kpi.active_students']['value']);
        $this->assertSame(1, $kpis['portal.dashboard.kpi.employees']['value']);
        $this->assertSame(1, $kpis['portal.dashboard.kpi.announcements']['value']);
    }

    public function test_quick_actions_filtered_by_permission(): void
    {
        $viewer = $this->userWithPermissions(['campus.view'], null);
        $response = $this->actingAs($viewer)->get(route('admin.dashboard'));
        $response->assertOk();
        $this->assertEmpty($response->viewData('dashboard')['quickActions']);

        $manager = $this->userWithPermissions(['students.manage', 'users.create'], null);
        $response = $this->actingAs($manager)->get(route('admin.dashboard'));
        $labels = collect($response->viewData('dashboard')['quickActions'])->pluck('permission');
        $this->assertContains('students.manage', $labels);
        $this->assertContains('users.create', $labels);
        $this->assertNotContains('campus.create', $labels);
    }
}
