<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAcademicTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campusA;

    private Campus $campusB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
        $this->campusA = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'A',
            'name_en' => 'Campus A', 'type' => 'mixed', 'status' => 'active',
        ]);
        $this->campusB = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'B',
            'name_en' => 'Campus B', 'type' => 'mixed', 'status' => 'active',
        ]);
    }

    private function userWithPermissions(array $permissionKeys, ?string $scopedCampusId = null): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => 'test_'.uniqid(),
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
            'must_change_password' => false,
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'campus_id' => $scopedCampusId,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    public function test_academic_year_store_creates_terms(): void
    {
        $user = $this->userWithPermissions(['academic_years.manage']);

        $this->actingAs($user)->post('/admin/academic-years', [
            'name' => '2026', 'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
            'status' => 'open',
            'terms' => [
                ['name' => 'First Term', 'kind' => 'term', 'starts_on' => '2026-01-05', 'ends_on' => '2026-04-30', 'sequence' => 1],
                ['name' => 'Second Term', 'kind' => 'term', 'starts_on' => '2026-05-05', 'ends_on' => '2026-09-30', 'sequence' => 2],
            ],
        ])->assertRedirect(route('admin.academic-years.index'));

        $year = AcademicYear::where('name', '2026')->firstOrFail();
        $this->assertSame($this->institution->id, $year->institution_id);
        $this->assertSame(2, $year->terms()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'academic_year.create', 'subject_id' => $year->id]);
    }

    public function test_academic_year_index_scoped_to_institution(): void
    {
        $other = Institution::create(['name_en' => 'Other', 'status' => 'active']);
        AcademicYear::create([
            'institution_id' => $other->id, 'name' => 'OTHER',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => 'MINE',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);

        $user = $this->userWithPermissions(['academic_years.view']);
        $response = $this->actingAs($user)->get('/admin/academic-years');
        $response->assertSee('MINE')->assertDontSee('OTHER');
    }

    public function test_faculty_store_scoped_to_allowed_campus(): void
    {
        $manager = $this->userWithPermissions(['faculties.manage'], $this->campusA->id);

        $this->actingAs($manager)->post('/admin/faculties', [
            'campus_id' => $this->campusB->id, 'code' => 'X', 'name_en' => 'Out of scope',
        ])->assertForbidden();

        $this->actingAs($manager)->post('/admin/faculties', [
            'campus_id' => $this->campusA->id, 'code' => 'SCI', 'name_en' => 'Science',
        ])->assertRedirect(route('admin.faculties.index'));

        $this->assertDatabaseHas('faculties', ['campus_id' => $this->campusA->id, 'code' => 'SCI']);
    }

    public function test_program_class_section_chain_via_ui(): void
    {
        $user = $this->userWithPermissions(
            ['programs.manage', 'classes.manage', 'academic_years.manage'],
            $this->campusA->id
        );
        $user->campusAssignments()->create(['campus_id' => $this->campusB->id, 'access_level' => 'member']);

        $level = \App\Models\EducationLevel::create(['code' => 'sec', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $dept = Department::create(['campus_id' => $this->campusA->id, 'code' => 'D', 'name_en' => 'Dept']);

        $this->actingAs($user)->post('/admin/programs', [
            'campus_id' => $this->campusA->id, 'department_id' => $dept->id,
            'education_level_id' => $level->id, 'code' => 'P1', 'name_en' => 'Program 1',
            'status' => 'active',
        ])->assertRedirect(route('admin.programs.index'));
        $program = \App\Models\Program::where('code', 'P1')->firstOrFail();

        // Cannot create a class under campus B's... actually program is in A; try wrong campus pairing.
        $this->actingAs($user)->post('/admin/classes', [
            'campus_id' => $this->campusB->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class X', 'sequence' => 1,
        ])->assertStatus(422);

        $this->actingAs($user)->post('/admin/classes', [
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class X', 'sequence' => 1,
        ])->assertRedirect(route('admin.classes.index'));
        $class = \App\Models\SchoolClass::where('name_en', 'Class X')->firstOrFail();

        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);

        $this->actingAs($user)->post('/admin/sections', [
            'class_id' => $class->id, 'academic_year_id' => $year->id,
            'name' => 'A', 'capacity' => 40, 'status' => 'active',
        ])->assertRedirect(route('admin.sections.index'));

        // Duplicate section name for same class+year rejected.
        $this->actingAs($user)->post('/admin/sections', [
            'class_id' => $class->id, 'academic_year_id' => $year->id,
            'name' => 'A', 'status' => 'active',
        ])->assertSessionHasErrors('name');

        $this->assertDatabaseHas('sections', ['name' => 'A', 'class_id' => $class->id]);
    }

    public function test_subject_store_and_unique_code(): void
    {
        $user = $this->userWithPermissions(['subjects.manage']);

        $this->actingAs($user)->post('/admin/subjects', [
            'code' => 'MAT101', 'name_en' => 'Math', 'is_credit_based' => '1', 'status' => 'active',
        ])->assertRedirect(route('admin.subjects.index'));

        $this->actingAs($user)->post('/admin/subjects', [
            'code' => 'MAT101', 'name_en' => 'Math 2', 'status' => 'active',
        ])->assertSessionHasErrors('code');

        $this->assertDatabaseHas('subjects', ['code' => 'MAT101', 'is_credit_based' => true]);
    }

    public function test_shift_crud_scoped_and_curriculum_subject_mapping(): void
    {
        $manager = $this->userWithPermissions(['classes.manage'], $this->campusA->id);

        $this->actingAs($manager)->post('/admin/shifts', [
            'campus_id' => $this->campusB->id, 'name' => 'Morning',
        ])->assertForbidden();

        $this->actingAs($manager)->post('/admin/shifts', [
            'campus_id' => $this->campusA->id, 'name' => 'Morning',
            'starts_at' => '07:30', 'ends_at' => '12:30',
        ])->assertRedirect(route('admin.shifts.index'));
        $this->assertDatabaseHas('shifts', ['campus_id' => $this->campusA->id, 'name' => 'Morning']);

        // Curriculum mapping (global, permission-gated).
        $currAdmin = $this->userWithPermissions(['curricula.view', 'curricula.manage']);
        $curriculum = \App\Models\Curriculum::create(['code' => 'test', 'name_en' => 'Test']);
        $version = \App\Models\CurriculumVersion::create(['curriculum_id' => $curriculum->id, 'version' => '1']);
        $subject = \App\Models\Subject::create(['code' => 'S1', 'name_en' => 'Subj']);
        $level = \App\Models\EducationLevel::create(['code' => 'pri', 'name_en' => 'Primary', 'category' => 'primary']);

        $this->actingAs($currAdmin)->post("/admin/curricula/{$version->id}/subjects", [
            'subject_id' => $subject->id, 'education_level_id' => $level->id,
            'is_compulsory' => '1', 'credit_hours' => 3, 'full_marks' => 100,
        ])->assertRedirect(route('admin.curricula.show', $version));

        $mapping = \App\Models\CurriculumSubject::firstOrFail();
        $this->assertTrue($mapping->is_compulsory);

        // Same subject+level cannot be mapped twice.
        $this->actingAs($currAdmin)->post("/admin/curricula/{$version->id}/subjects", [
            'subject_id' => $subject->id, 'education_level_id' => $level->id,
        ])->assertSessionHasErrors('subject_id');

        // Viewer without manage permission cannot add.
        $viewer = $this->userWithPermissions(['curricula.view']);
        $subject2 = \App\Models\Subject::create(['code' => 'S2', 'name_en' => 'Subj2']);
        $this->actingAs($viewer)->post("/admin/curricula/{$version->id}/subjects", [
            'subject_id' => $subject2->id, 'education_level_id' => $level->id,
        ])->assertForbidden();
    }

    public function test_grading_scale_version_rules_sync(): void
    {
        $admin = $this->userWithPermissions(['curricula.manage']);

        $this->actingAs($admin)->post('/admin/grading-scales', [
            'name' => 'NCTB 5-point',
        ])->assertRedirect(route('admin.grading-scales.index'));
        $scale = \App\Models\GradingScale::firstOrFail();

        $this->actingAs($admin)->post("/admin/grading-scales/{$scale->id}/versions", [
            'version' => '2026', 'effective_from' => '2026-01-01',
            'rules' => [
                ['min_percent' => 80, 'max_percent' => 100, 'letter' => 'A+', 'grade_point' => 5.00],
                ['min_percent' => 0, 'max_percent' => 32, 'letter' => 'F'],
            ],
        ])->assertRedirect(route('admin.grading-scales.show', $scale));

        $version = $scale->versions()->firstOrFail();
        $this->assertSame(2, $version->rules()->count());

        // Overlapping/invalid rule rejected: max < min.
        $this->actingAs($admin)->put("/admin/grading-scales/{$scale->id}/versions/{$version->id}", [
            'version' => '2026',
            'rules' => [
                ['min_percent' => 50, 'max_percent' => 40, 'letter' => 'X'],
            ],
        ])->assertSessionHasErrors();
    }

    public function test_assessment_scheme_components_sync(): void
    {
        $admin = $this->userWithPermissions(['curricula.manage']);
        $curriculum = \App\Models\Curriculum::create(['code' => 'c2', 'name_en' => 'C2']);
        $version = \App\Models\CurriculumVersion::create(['curriculum_id' => $curriculum->id, 'version' => '1']);

        $this->actingAs($admin)->post('/admin/assessment-schemes', [
            'curriculum_version_id' => $version->id, 'name' => 'Standard',
            'components' => [
                ['name' => 'Final exam', 'type' => 'exam', 'max_marks' => 100, 'pass_marks' => 33, 'weight' => 70],
                ['name' => 'Class test', 'type' => 'quiz', 'max_marks' => 20, 'weight' => 30],
            ],
        ])->assertRedirect(route('admin.assessment-schemes.index'));

        $scheme = \App\Models\AssessmentScheme::firstOrFail();
        $this->assertSame(2, $scheme->components()->count());
        $this->assertDatabaseHas('assessment_components', ['name' => 'Final exam', 'type' => 'exam']);
    }

    public function test_promotion_and_graduation_policy_store(): void
    {
        $manager = $this->userWithPermissions(['programs.manage'], $this->campusA->id);
        $level = \App\Models\EducationLevel::create(['code' => 'deg', 'name_en' => 'Degree', 'category' => 'higher']);
        $program = \App\Models\Program::create([
            'campus_id' => $this->campusA->id, 'education_level_id' => $level->id,
            'code' => 'BBA', 'name_en' => 'BBA', 'status' => 'active',
        ]);

        $this->actingAs($manager)->post('/admin/policies/promotion', [
            'program_id' => $program->id, 'name' => 'Std promotion',
            'min_attendance_pct' => 75, 'min_gpa' => 2.00,
        ])->assertRedirect(route('admin.policies.index'));

        $this->actingAs($manager)->post('/admin/policies/graduation', [
            'program_id' => $program->id, 'name' => 'Degree req',
            'min_cgpa' => 2.50, 'min_credits' => 120,
        ])->assertRedirect(route('admin.policies.index'));

        $this->assertDatabaseHas('promotion_policies', ['program_id' => $program->id, 'name' => 'Std promotion']);
        $this->assertDatabaseHas('graduation_policies', ['program_id' => $program->id, 'min_cgpa' => 2.50]);

        // Program in out-of-scope campus rejected.
        $programB = \App\Models\Program::create([
            'campus_id' => $this->campusB->id, 'education_level_id' => $level->id,
            'code' => 'BBA2', 'name_en' => 'BBA2', 'status' => 'active',
        ]);
        $this->actingAs($manager)->post('/admin/policies/promotion', [
            'program_id' => $programB->id, 'name' => 'X',
        ])->assertForbidden();
    }

    public function test_department_rejects_faculty_from_other_campus(): void
    {
        $facultyB = Faculty::create(['campus_id' => $this->campusB->id, 'code' => 'F', 'name_en' => 'F']);
        $admin = $this->userWithPermissions(['departments.manage']);
        // Unrestricted: give super_admin-like scope via campus assignment on both campuses.
        $admin->campusAssignments()->create(['campus_id' => $this->campusA->id, 'access_level' => 'admin']);
        $admin->campusAssignments()->create(['campus_id' => $this->campusB->id, 'access_level' => 'admin']);

        $this->actingAs($admin)->post('/admin/departments', [
            'campus_id' => $this->campusA->id, 'faculty_id' => $facultyB->id,
            'code' => 'D1', 'name_en' => 'Dept',
        ])->assertStatus(422);
    }
}
