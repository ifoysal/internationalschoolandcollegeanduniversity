<?php

namespace Tests\Feature;

use App\Models\AcademicCalendarEvent;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\EducationLevel;
use App\Models\EnrollmentPromotion;
use App\Models\EnrollmentStatusHistory;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Program;
use App\Models\ProgramGroup;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\SubjectCategory;
use App\Models\SubjectCombination;
use App\Models\SubjectGroup;
use App\Models\SystemIntegration;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminGapModulesTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'A',
            'name_en' => 'Campus A', 'type' => 'mixed', 'status' => 'active',
        ]);
    }

    private function userWithPermissions(array $permissionKeys): User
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
            'campus_id' => $this->campus->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function year(string $name = '2026'): AcademicYear
    {
        return AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => $name,
            'starts_on' => $name.'-01-01', 'ends_on' => $name.'-12-31',
        ]);
    }

    // --- Academic calendar ---

    public function test_calendar_requires_permission_and_crud_works(): void
    {
        $year = $this->year();
        $viewer = $this->userWithPermissions(['academic_years.view']);
        $manager = $this->userWithPermissions(['academic_years.view', 'academic_years.manage']);

        $this->actingAs($viewer)->get('/admin/calendar')->assertOk();
        $this->actingAs($viewer)->post('/admin/calendar', [
            'academic_year_id' => $year->id, 'title' => 'Eid', 'type' => 'holiday',
            'starts_on' => '2026-03-20',
        ])->assertForbidden();

        $this->actingAs($manager)->post('/admin/calendar', [
            'academic_year_id' => $year->id, 'title' => 'Eid Holidays', 'type' => 'holiday',
            'starts_on' => '2026-03-20', 'ends_on' => '2026-03-22',
        ])->assertRedirect();

        $event = AcademicCalendarEvent::firstOrFail();
        $this->assertSame('Eid Holidays', $event->title);

        $this->actingAs($manager)->put("/admin/calendar/{$event->id}", [
            'academic_year_id' => $year->id, 'title' => 'Eid Break', 'type' => 'holiday',
            'starts_on' => '2026-03-21',
        ])->assertRedirect();
        $this->assertSame('Eid Break', $event->fresh()->title);

        $this->actingAs($manager)->delete("/admin/calendar/{$event->id}")->assertRedirect();
        $this->assertDatabaseMissing('academic_calendar_events', ['id' => $event->id]);
    }

    public function test_calendar_rejects_bad_dates(): void
    {
        $year = $this->year();
        $manager = $this->userWithPermissions(['academic_years.manage']);

        $this->actingAs($manager)->post('/admin/calendar', [
            'academic_year_id' => $year->id, 'title' => 'Bad', 'type' => 'holiday',
            'starts_on' => '2026-03-22', 'ends_on' => '2026-03-20',
        ])->assertSessionHasErrors('ends_on');
    }

    // --- Subject taxonomy ---

    public function test_taxonomy_crud_and_in_use_guard(): void
    {
        $manager = $this->userWithPermissions(['subjects.view', 'subjects.manage']);
        $viewer = $this->userWithPermissions(['subjects.view']);

        $this->actingAs($viewer)->get('/admin/subject-taxonomy')->assertOk();
        $this->actingAs($viewer)->post('/admin/subject-taxonomy/categories', [
            'name_en' => 'Science',
        ])->assertForbidden();

        $this->actingAs($manager)->post('/admin/subject-taxonomy/categories', [
            'name_en' => 'Science', 'name_bn' => 'বিজ্ঞান',
        ])->assertRedirect();
        $category = SubjectCategory::firstOrFail();

        $this->actingAs($manager)->post('/admin/subject-taxonomy/groups', [
            'name_en' => 'Compulsory',
        ])->assertRedirect();
        $this->assertDatabaseHas('subject_groups', ['name_en' => 'Compulsory']);

        // Deleting a category referenced by a subject is blocked.
        Subject::create(['code' => 'PHY101', 'name_en' => 'Physics', 'subject_category_id' => $category->id, 'status' => 'active']);
        $this->actingAs($manager)->delete("/admin/subject-taxonomy/categories/{$category->id}")
            ->assertStatus(422);
    }

    // --- Subject combinations ---

    public function test_combinations_group_and_items(): void
    {
        $level = EducationLevel::create(['code' => 'ug', 'name_en' => 'Undergraduate', 'category' => 'university']);
        $program = Program::create([
            'campus_id' => $this->campus->id, 'education_level_id' => $level->id,
            'code' => 'BSC', 'name_en' => 'BSc', 'status' => 'active',
        ]);
        $subjectA = Subject::create(['code' => 'PHY', 'name_en' => 'Physics', 'status' => 'active']);
        $subjectB = Subject::create(['code' => 'CHEM', 'name_en' => 'Chemistry', 'status' => 'active']);

        $manager = $this->userWithPermissions(['subjects.view', 'subjects.manage']);

        $this->actingAs($manager)->post('/admin/subject-combinations/groups', [
            'program_id' => $program->id, 'name' => 'Science',
        ])->assertRedirect();
        $group = ProgramGroup::firstOrFail();

        $this->actingAs($manager)->post('/admin/subject-combinations', [
            'group_id' => $group->id, 'name' => 'PCB',
            'subject_ids' => [$subjectA->id, $subjectB->id],
        ])->assertRedirect();

        $combination = SubjectCombination::firstOrFail();
        $this->assertCount(2, $combination->items);

        $this->actingAs($manager)->put("/admin/subject-combinations/{$combination->id}/items", [
            'name' => 'PCMB', 'subject_ids' => [$subjectA->id],
        ])->assertRedirect();

        $combination->refresh();
        $this->assertSame('PCMB', $combination->name);
        $this->assertSame([$subjectA->id], $combination->items()->pluck('subject_id')->all());
    }

    // --- Promotions ---

    private function promotionContext(): array
    {
        $level = EducationLevel::create(['code' => 'sec', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $fromYear = $this->year('2025');
        $toYear = $this->year('2026');
        $program = Program::create([
            'campus_id' => $this->campus->id, 'education_level_id' => $level->id,
            'code' => 'HSC', 'name_en' => 'HSC', 'status' => 'active',
        ]);
        $fromClass = SchoolClass::create([
            'campus_id' => $this->campus->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 11', 'sequence' => 1,
        ]);
        $toClass = SchoolClass::create([
            'campus_id' => $this->campus->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 12', 'sequence' => 2,
        ]);
        $fromSection = Section::create(['class_id' => $fromClass->id, 'academic_year_id' => $fromYear->id, 'name' => 'A']);
        $toSection = Section::create(['class_id' => $toClass->id, 'academic_year_id' => $toYear->id, 'name' => 'A']);

        $student = Student::create(['institution_id' => $this->institution->id, 'student_no' => 'P1', 'status' => 'active']);
        $enrollment = StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campus->id,
            'academic_year_id' => $fromYear->id, 'program_id' => $program->id,
            'class_id' => $fromClass->id, 'section_id' => $fromSection->id,
            'status' => 'active', 'started_on' => '2025-01-15',
        ]);

        return compact('fromYear', 'toYear', 'fromSection', 'toSection', 'student', 'enrollment');
    }

    public function test_promotion_run_moves_enrollments(): void
    {
        extract($this->promotionContext());
        $manager = $this->userWithPermissions(['enrollments.view', 'enrollments.manage']);

        $this->actingAs($manager)->get('/admin/promotions')->assertOk();

        $this->actingAs($manager)->post('/admin/promotions/run', [
            'from_year_id' => $fromYear->id, 'from_section_id' => $fromSection->id,
            'to_year_id' => $toYear->id, 'to_section_id' => $toSection->id,
        ])->assertRedirect();

        $this->assertSame('completed', $enrollment->fresh()->status);
        $new = StudentEnrollment::where('student_id', $student->id)
            ->where('academic_year_id', $toYear->id)->firstOrFail();
        $this->assertSame('active', $new->status);
        $this->assertSame($toSection->id, $new->section_id);

        $this->assertDatabaseHas('enrollment_promotions', [
            'from_enrollment_id' => $enrollment->id, 'to_enrollment_id' => $new->id,
        ]);
        $this->assertTrue(EnrollmentStatusHistory::where('enrollment_id', $new->id)
            ->where('to_status', 'active')->exists());

        // Re-running skips students already enrolled in the target year.
        $this->actingAs($manager)->post('/admin/promotions/run', [
            'from_year_id' => $fromYear->id, 'from_section_id' => $fromSection->id,
            'to_year_id' => $toYear->id, 'to_section_id' => $toSection->id,
        ])->assertRedirect();
        $this->assertSame(1, EnrollmentPromotion::count());
    }

    public function test_promotion_requires_matching_year_section(): void
    {
        extract($this->promotionContext());
        $manager = $this->userWithPermissions(['enrollments.manage']);
        $otherYear = $this->year('2024');

        // Target section belongs to a different year than claimed.
        $this->actingAs($manager)->post('/admin/promotions/run', [
            'from_year_id' => $fromYear->id, 'from_section_id' => $fromSection->id,
            'to_year_id' => $otherYear->id, 'to_section_id' => $toSection->id,
        ])->assertStatus(422);
    }

    // --- System jobs & integrations ---

    public function test_system_jobs_page_and_integrations_toggle(): void
    {
        $viewer = $this->userWithPermissions(['audit.view']);
        $manager = $this->userWithPermissions(['integrations.manage']);

        $this->actingAs($viewer)->get('/admin/system-jobs')->assertOk();
        $this->actingAs($viewer)->get('/admin/integrations')->assertForbidden();

        $integration = SystemIntegration::create([
            'key' => 'smtp', 'name' => 'SMTP Mail', 'is_active' => false,
        ]);

        $this->actingAs($manager)->get('/admin/integrations')->assertOk();
        $this->actingAs($manager)->post("/admin/integrations/{$integration->id}/toggle")
            ->assertRedirect();
        $this->assertTrue($integration->fresh()->is_active);

        $this->actingAs($manager)->put("/admin/integrations/{$integration->id}", [
            'settings' => '{"host":"smtp.example.com","port":587}',
        ])->assertRedirect();
        $this->assertSame('smtp.example.com', $integration->fresh()->settings['host']);

        $this->actingAs($manager)->put("/admin/integrations/{$integration->id}", [
            'settings' => 'not-json',
        ])->assertSessionHas('error');
    }
}
