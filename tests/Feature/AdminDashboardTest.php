<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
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

    public function test_academic_year_selector_filters_dashboard_kpis(): void
    {
        $this->seedStudentOnCampus($this->campusA, 'STU-2026');

        // Second academic year with its own enrollment on campus A.
        $year2027 = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2027',
            'starts_on' => '2027-01-01', 'ends_on' => '2027-12-31', 'status' => 'open',
        ]);
        $level = EducationLevel::firstOrCreate(['code' => 'secondary'], ['name_en' => 'Secondary', 'category' => 'secondary']);
        $program = Program::firstOrCreate(
            ['campus_id' => $this->campusA->id, 'code' => 'PROG-A'],
            ['education_level_id' => $level->id, 'name_en' => 'Program A', 'status' => 'active'],
        );
        $class = SchoolClass::firstOrCreate(
            ['campus_id' => $this->campusA->id, 'program_id' => $program->id, 'name_en' => 'Class A'],
            ['education_level_id' => $level->id, 'sequence' => 1],
        );
        $student = Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'STU-2027', 'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year2027->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'active', 'started_on' => '2027-01-10',
        ]);

        $user = $this->adminUser();

        // Unfiltered: both enrollments count.
        $kpis = collect($this->actingAs($user)->get(route('admin.dashboard'))
            ->viewData('dashboard')['kpis'])->keyBy('label');
        $this->assertSame(2, $kpis['portal.dashboard.kpi.active_students']['value']);

        // Select 2027 via the portal context endpoint.
        $this->actingAs($user)->post(route('portal.year'), ['academic_year_id' => $year2027->id])
            ->assertRedirect();
        $this->assertEquals($year2027->id, session('portal.academic_year_id'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.year_switch']);

        $kpis = collect($this->actingAs($user)->get(route('admin.dashboard'))
            ->viewData('dashboard')['kpis'])->keyBy('label');
        $this->assertSame(1, $kpis['portal.dashboard.kpi.active_students']['value']);

        // "All years" clears the filter.
        $this->actingAs($user)->post(route('portal.year'), ['academic_year_id' => ''])->assertRedirect();
        $kpis = collect($this->actingAs($user)->get(route('admin.dashboard'))
            ->viewData('dashboard')['kpis'])->keyBy('label');
        $this->assertSame(2, $kpis['portal.dashboard.kpi.active_students']['value']);
    }

    public function test_academic_year_switch_rejects_foreign_year(): void
    {
        $other = Institution::create(['name_en' => 'Other', 'status' => 'active']);
        $foreignYear = AcademicYear::create([
            'institution_id' => $other->id, 'name' => '2099',
            'starts_on' => '2099-01-01', 'ends_on' => '2099-12-31', 'status' => 'open',
        ]);

        $user = $this->adminUser();

        $this->actingAs($user)->post(route('portal.year'), ['academic_year_id' => $foreignYear->id])
            ->assertForbidden();
        $this->assertNull(session('portal.academic_year_id'));
    }

    public function test_term_switch_sets_context_and_rejects_foreign_term(): void
    {
        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open',
        ]);
        $term = AcademicTerm::create([
            'academic_year_id' => $year->id, 'name' => 'First Term', 'kind' => 'term',
            'starts_on' => '2026-01-05', 'ends_on' => '2026-04-30', 'sequence' => 1,
        ]);
        $otherYear = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2027',
            'starts_on' => '2027-01-01', 'ends_on' => '2027-12-31', 'status' => 'planned',
        ]);
        $foreignTerm = AcademicTerm::create([
            'academic_year_id' => $otherYear->id, 'name' => 'X', 'kind' => 'term',
            'starts_on' => '2027-01-05', 'ends_on' => '2027-04-30', 'sequence' => 1,
        ]);

        $user = $this->adminUser();

        // Term requires a selected year.
        $this->actingAs($user)->post(route('portal.term'), ['academic_term_id' => $term->id])
            ->assertForbidden();

        $this->actingAs($user)->post(route('portal.year'), ['academic_year_id' => $year->id]);
        $this->actingAs($user)->post(route('portal.term'), ['academic_term_id' => $term->id])
            ->assertRedirect();
        $this->assertEquals($term->id, session('portal.academic_term_id'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.term_switch']);

        // Term from another year is rejected.
        $this->actingAs($user)->post(route('portal.term'), ['academic_term_id' => $foreignTerm->id])
            ->assertForbidden();

        // Switching year clears the term.
        $this->actingAs($user)->post(route('portal.year'), ['academic_year_id' => $otherYear->id]);
        $this->assertNull(session('portal.academic_term_id'));
    }

    public function test_academic_widget_gated_by_permission(): void
    {
        $viewer = $this->userWithPermissions(['campus.view'], null);
        $dashboard = $this->actingAs($viewer)->get(route('admin.dashboard'))->viewData('dashboard');
        $this->assertEmpty($dashboard['academic']);

        $academic = $this->userWithPermissions(['exams.view', 'results.view'], null);
        $dashboard = $this->actingAs($academic)->get(route('admin.dashboard'))->viewData('dashboard');
        $this->assertCount(2, $dashboard['academic']);
    }

    public function test_finance_widget_gated_by_permission(): void
    {
        $viewer = $this->userWithPermissions(['campus.view'], null);
        $dashboard = $this->actingAs($viewer)->get(route('admin.dashboard'))->viewData('dashboard');
        $this->assertNull($dashboard['finance']);

        $accountant = $this->userWithPermissions(['payments.view', 'invoices.view'], null);
        $dashboard = $this->actingAs($accountant)->get(route('admin.dashboard'))->viewData('dashboard');
        $this->assertNotNull($dashboard['finance']);
        $this->assertSame(0, $dashboard['finance']['month_collected']);
        $this->assertCount(6, $dashboard['finance']['trend']);
    }

    public function test_system_info_page_requires_permission(): void
    {
        $viewer = $this->userWithPermissions(['campus.view'], null);
        $this->actingAs($viewer)->get(route('admin.system.info'))->assertForbidden();

        $manager = $this->userWithPermissions(['institution.manage'], null);
        $this->actingAs($manager)->get(route('admin.system.info'))
            ->assertOk()
            ->assertSee('Institutional ERP');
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
