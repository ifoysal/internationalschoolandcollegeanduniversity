<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\CourseRegistration;
use App\Models\Curriculum;
use App\Models\CurriculumSubject;
use App\Models\CurriculumVersion;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCourseRegistrationTest extends TestCase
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

    private function makeEnrollmentFixture(string $campusId, string $studentNo = 'S-CR1'): array
    {
        $level = EducationLevel::create(['code' => 'cr'.substr(uniqid(), -4), 'name_en' => 'Level', 'category' => 'university']);
        $program = Program::create([
            'campus_id' => $campusId, 'education_level_id' => $level->id,
            'code' => 'BSC', 'name_en' => 'BSc', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $campusId, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Year 1', 'sequence' => 1,
        ]);
        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $section = Section::create([
            'class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A', 'status' => 'active',
        ]);

        $curriculum = Curriculum::create(['code' => 'cur'.substr(uniqid(), -4), 'name_en' => 'Curriculum']);
        $version = CurriculumVersion::create(['curriculum_id' => $curriculum->id, 'version' => '1']);

        $subjects = collect(['CS101' => 'Intro CS', 'MA101' => 'Calculus'])->map(function ($name, $code) use ($version, $level) {
            $subject = Subject::create(['code' => $code, 'name_en' => $name, 'status' => 'active']);
            CurriculumSubject::create([
                'curriculum_version_id' => $version->id, 'subject_id' => $subject->id,
                'education_level_id' => $level->id,
                'is_compulsory' => true, 'credit_hours' => 3,
            ]);
            return $subject;
        })->values();
        $outside = Subject::create(['code' => 'XX999', 'name_en' => 'Outside', 'status' => 'active']);

        $student = Student::create([
            'institution_id' => $this->institution->id, 'student_no' => $studentNo, 'status' => 'active',
        ]);
        StudentProfile::create(['student_id' => $student->id, 'name_en' => 'Student '.$studentNo]);

        $enrollment = StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $campusId,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'section_id' => $section->id,
            'curriculum_version_id' => $version->id,
            'status' => 'active', 'started_on' => '2026-01-05',
        ]);

        $term = AcademicTerm::create([
            'academic_year_id' => $year->id, 'name' => 'Fall', 'kind' => 'semester',
            'starts_on' => '2026-01-15', 'ends_on' => '2026-05-15', 'sequence' => 1,
        ]);
        $otherYear = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2027',
            'starts_on' => '2027-01-01', 'ends_on' => '2027-12-31',
        ]);
        $foreignTerm = AcademicTerm::create([
            'academic_year_id' => $otherYear->id, 'name' => 'Spring', 'kind' => 'semester',
            'starts_on' => '2027-01-15', 'ends_on' => '2027-05-15', 'sequence' => 1,
        ]);

        return compact('enrollment', 'term', 'foreignTerm', 'subjects', 'outside', 'student', 'year');
    }

    public function test_course_registration_flow(): void
    {
        $manager = $this->userWithPermissions(['enrollments.view', 'enrollments.manage'], $this->campusA->id);
        ['enrollment' => $enrollment, 'term' => $term, 'subjects' => $subjects] = $this->makeEnrollmentFixture($this->campusA->id);

        $this->actingAs($manager)->get('/admin/course-registrations')->assertOk();
        $this->actingAs($manager)->get('/admin/course-registrations/create?enrollment_id='.$enrollment->id.'&term_id='.$term->id)->assertOk();

        $this->actingAs($manager)->post('/admin/course-registrations', [
            'enrollment_id' => $enrollment->id,
            'term_id' => $term->id,
            'subject_ids' => [$subjects[0]->id, $subjects[1]->id],
        ])->assertRedirect();

        $this->assertSame(2, CourseRegistration::count());
        $this->assertSame('3.0', (string) CourseRegistration::first()->credits);
        $this->assertDatabaseHas('course_registrations', [
            'enrollment_id' => $enrollment->id, 'term_id' => $term->id,
            'subject_id' => $subjects[0]->id, 'status' => 'registered',
        ]);

        // Re-submitting is idempotent (updateOrCreate, no duplicates).
        $this->actingAs($manager)->post('/admin/course-registrations', [
            'enrollment_id' => $enrollment->id,
            'term_id' => $term->id,
            'subject_ids' => [$subjects[0]->id],
        ]);
        $this->assertSame(2, CourseRegistration::count());

        // Drop one registration.
        $reg = CourseRegistration::where('subject_id', $subjects[0]->id)->firstOrFail();
        $this->actingAs($manager)->post("/admin/course-registrations/{$reg->id}/status", ['status' => 'dropped'])->assertRedirect();
        $this->assertSame('dropped', $reg->fresh()->status);

        // Index shows it.
        $this->actingAs($manager)->get('/admin/course-registrations?term_id='.$term->id)
            ->assertOk()->assertSee('dropped');
    }

    public function test_course_registration_validation(): void
    {
        $manager = $this->userWithPermissions(['enrollments.view', 'enrollments.manage'], $this->campusA->id);
        ['enrollment' => $enrollment, 'term' => $term, 'foreignTerm' => $foreignTerm, 'outside' => $outside, 'subjects' => $subjects] = $this->makeEnrollmentFixture($this->campusA->id);

        // Subject outside the curriculum → 422.
        $this->actingAs($manager)->post('/admin/course-registrations', [
            'enrollment_id' => $enrollment->id, 'term_id' => $term->id,
            'subject_ids' => [$outside->id],
        ])->assertStatus(422);

        // Term from another academic year → 422.
        $this->actingAs($manager)->post('/admin/course-registrations', [
            'enrollment_id' => $enrollment->id, 'term_id' => $foreignTerm->id,
            'subject_ids' => [$subjects[0]->id],
        ])->assertStatus(422);

        // Inactive enrollment → 422.
        $enrollment->update(['status' => 'withdrawn']);
        $this->actingAs($manager)->post('/admin/course-registrations', [
            'enrollment_id' => $enrollment->id, 'term_id' => $term->id,
            'subject_ids' => [$subjects[0]->id],
        ])->assertStatus(422);

        $this->assertSame(0, CourseRegistration::count());
    }

    public function test_course_registration_campus_scope(): void
    {
        $manager = $this->userWithPermissions(['enrollments.view', 'enrollments.manage'], $this->campusA->id);
        ['enrollment' => $enrollmentB, 'term' => $termB, 'subjects' => $subjectsB] = $this->makeEnrollmentFixture($this->campusB->id, 'S-CRB');

        // Campus-A-scoped user cannot register for a campus-B enrollment.
        $this->actingAs($manager)->post('/admin/course-registrations', [
            'enrollment_id' => $enrollmentB->id, 'term_id' => $termB->id,
            'subject_ids' => [$subjectsB[0]->id],
        ])->assertForbidden();

        $this->assertSame(0, CourseRegistration::count());
    }

    public function test_student_document_upload_and_verify(): void
    {
        Storage::fake('local');
        $manager = $this->userWithPermissions(['students.view', 'students.manage'], $this->campusA->id);
        ['student' => $student] = $this->makeEnrollmentFixture($this->campusA->id);

        $this->actingAs($manager)->get("/admin/students/{$student->id}")->assertOk();

        $this->actingAs($manager)->post("/admin/students/{$student->id}/documents", [
            'type' => 'nid',
            'file' => UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $doc = $student->documents()->sole();
        $this->assertSame('nid', $doc->type);
        $this->assertNotNull($doc->file_id);
        $this->assertNull($doc->verified_at);
        Storage::disk('local')->assertExists($doc->file->path);

        // Verify then unverify.
        $this->actingAs($manager)->post("/admin/students/{$student->id}/documents/{$doc->id}/verify")->assertRedirect();
        $this->assertNotNull($doc->fresh()->verified_at);

        $this->actingAs($manager)->post("/admin/students/{$student->id}/documents/{$doc->id}/unverify")->assertRedirect();
        $this->assertNull($doc->fresh()->verified_at);

        // Download is logged and works.
        $this->actingAs($manager)->get("/admin/student-documents/{$doc->id}/download")->assertOk();
        $this->assertDatabaseHas('file_access_logs', ['file_upload_id' => $doc->file_id, 'action' => 'download']);
    }

    public function test_student_document_requires_permission(): void
    {
        Storage::fake('local');
        $viewer = $this->userWithPermissions(['students.view'], $this->campusA->id);
        ['student' => $student] = $this->makeEnrollmentFixture($this->campusA->id);

        $this->actingAs($viewer)->post("/admin/students/{$student->id}/documents", [
            'type' => 'nid',
            'file' => UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'),
        ])->assertForbidden();

        $this->assertSame(0, $student->documents()->count());
    }
}
