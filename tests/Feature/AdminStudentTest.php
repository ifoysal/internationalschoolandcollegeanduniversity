<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminStudentTest extends TestCase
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

    private function makeEnrollmentContext(): array
    {
        $level = EducationLevel::create(['code' => 'sec', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $program = Program::create([
            'campus_id' => $this->campusA->id, 'education_level_id' => $level->id,
            'code' => 'HSC', 'name_en' => 'HSC', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 11', 'sequence' => 1,
        ]);
        $section = Section::create([
            'class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A',
        ]);

        return compact('level', 'year', 'program', 'class', 'section');
    }

    private function makeStudent(string $no = 'S001'): Student
    {
        return Student::create([
            'institution_id' => $this->institution->id,
            'student_no' => $no, 'status' => 'applicant',
        ]);
    }

    public function test_student_store_creates_profile_and_history(): void
    {
        $user = $this->userWithPermissions(['students.manage']);

        $this->actingAs($user)->post('/admin/students', [
            'student_no' => 'S100', 'status' => 'applicant',
            'name_en' => 'Rahim Uddin', 'father_name' => 'Karim Uddin',
            'dob' => '2010-05-01', 'gender' => 'male', 'blood_group' => 'B+',
        ])->assertRedirect();

        $student = Student::where('student_no', 'S100')->firstOrFail();
        $this->assertSame($this->institution->id, $student->institution_id);
        $this->assertSame('Rahim Uddin', $student->profile->name_en);
        $this->assertSame(1, $student->statusHistories()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'student.create', 'subject_id' => $student->id]);
    }

    public function test_student_no_unique_per_institution(): void
    {
        $user = $this->userWithPermissions(['students.manage']);
        $this->makeStudent('DUP1');

        $this->actingAs($user)->post('/admin/students', [
            'student_no' => 'DUP1', 'status' => 'applicant', 'name_en' => 'Dup',
        ])->assertSessionHasErrors('student_no');
    }

    public function test_guardian_link_find_or_create(): void
    {
        $user = $this->userWithPermissions(['students.manage']);
        $student = $this->makeStudent();

        $this->actingAs($user)->post("/admin/students/{$student->id}/guardians", [
            'guardian_name' => 'Karim Uddin', 'guardian_phone' => '01711000000',
            'relation' => 'father', 'is_primary' => '1', 'can_pay' => '1',
        ])->assertRedirect(route('admin.students.show', $student));

        $guardian = \App\Models\Guardian::where('phone', '01711000000')->firstOrFail();
        $this->assertSame('Karim Uddin', $guardian->name);
        $this->assertTrue((bool) $student->guardians()->where('guardians.id', $guardian->id)->first()->pivot->is_primary);

        // Second link same phone+student updates rather than duplicates.
        $this->actingAs($user)->post("/admin/students/{$student->id}/guardians", [
            'guardian_name' => 'Karim Uddin', 'guardian_phone' => '01711000000',
            'relation' => 'guardian',
        ])->assertRedirect();
        $this->assertSame(1, $student->guardianLinks()->count());
        $this->assertSame('guardian', $student->guardianLinks()->first()->relation);
    }

    public function test_enrollment_store_and_duplicate_active_guard(): void
    {
        ['year' => $year, 'program' => $program, 'class' => $class, 'section' => $section] = $this->makeEnrollmentContext();
        $student = $this->makeStudent();
        $manager = $this->userWithPermissions(['enrollments.manage'], $this->campusA->id);

        $payload = [
            'student_id' => $student->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'section_id' => $section->id,
            'roll_no' => '01', 'status' => 'active', 'started_on' => '2026-01-15',
        ];
        $this->actingAs($manager)->post('/admin/enrollments', $payload)
            ->assertRedirect(route('admin.enrollments.index'));

        $this->assertDatabaseHas('student_enrollments', ['student_id' => $student->id, 'roll_no' => '01']);
        $this->assertDatabaseHas('enrollment_status_histories', ['to_status' => 'active']);

        // Duplicate active enrollment for same student+year+program rejected.
        $student2 = $this->makeStudent('S002');
        $payload['student_id'] = $student2->id;
        $payload['roll_no'] = '02';
        $this->actingAs($manager)->post('/admin/enrollments', $payload)->assertRedirect();

        // Now try a second ACTIVE enrollment for student2 same year/program → 422.
        $payload['roll_no'] = '03';
        $this->actingAs($manager)->post('/admin/enrollments', $payload)->assertStatus(422);

        // Section mismatch: section belongs to different class → 422.
        $otherClass = SchoolClass::create([
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $class->education_level_id, 'name_en' => 'Class 12', 'sequence' => 2,
        ]);
        $payload['student_id'] = $this->makeStudent('S003')->id;
        $payload['class_id'] = $otherClass->id;
        $payload['section_id'] = $section->id; // section of Class 11
        $payload['roll_no'] = '01';
        $this->actingAs($manager)->post('/admin/enrollments', $payload)->assertStatus(422);
    }

    public function test_scoped_user_cannot_enroll_in_other_campus(): void
    {
        ['year' => $year, 'program' => $program, 'class' => $class] = $this->makeEnrollmentContext();
        // class/program are in campusA; manager scoped to A tries campusB payload
        $student = $this->makeStudent();
        $manager = $this->userWithPermissions(['enrollments.manage'], $this->campusA->id);

        $this->actingAs($manager)->post('/admin/enrollments', [
            'student_id' => $student->id, 'campus_id' => $this->campusB->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'active', 'started_on' => '2026-01-15',
        ])->assertForbidden();
    }

    public function test_scoped_student_visibility_via_enrollment(): void
    {
        ['year' => $year, 'program' => $program, 'class' => $class] = $this->makeEnrollmentContext();
        $enrolled = $this->makeStudent('ENR1');
        $unenrolled = $this->makeStudent('UNENR1');
        StudentEnrollment::create([
            'student_id' => $enrolled->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'active', 'started_on' => '2026-01-15',
        ]);

        $viewer = $this->userWithPermissions(['students.view'], $this->campusA->id);
        $response = $this->actingAs($viewer)->get('/admin/students');
        $response->assertSee('ENR1')->assertDontSee('UNENR1');

        // Scoped viewer cannot open unenrolled student's page.
        $this->actingAs($viewer)->get("/admin/students/{$unenrolled->id}")->assertForbidden();
        $this->actingAs($viewer)->get("/admin/students/{$enrolled->id}")->assertOk();
    }

    public function test_student_sub_records(): void
    {
        $user = $this->userWithPermissions(['students.manage']);
        $student = $this->makeStudent('SUB1');

        $this->actingAs($user)->post("/admin/students/{$student->id}/identifiers", [
            'type' => 'nid', 'value' => '1234567890',
        ])->assertRedirect();
        $this->assertSame(1, $student->identifiers()->count());

        // Duplicate (type, value) rejected.
        $this->actingAs($user)->post("/admin/students/{$student->id}/identifiers", [
            'type' => 'nid', 'value' => '1234567890',
        ])->assertSessionHasErrors('value');

        $this->actingAs($user)->post("/admin/students/{$student->id}/previous-education", [
            'institution_name' => 'Dhaka College', 'level' => 'HSC', 'result' => 'GPA 5', 'year' => 2025,
        ])->assertRedirect();
        $this->assertSame(1, $student->previousEducation()->count());

        $this->actingAs($user)->post("/admin/students/{$student->id}/medical-records", [
            'allergies' => 'Penicillin', 'conditions' => 'Asthma',
        ])->assertRedirect();
        $this->assertSame(1, $student->medicalRecords()->count());
        $this->assertSame('Penicillin', $student->medicalRecords()->first()->allergies);
    }

    public function test_student_address_geo_validation(): void
    {
        $user = $this->userWithPermissions(['students.manage']);
        $student = $this->makeStudent('ADDR1');
        $division = \App\Models\GeoDivision::create(['code' => 'DHA', 'name_en' => 'Dhaka']);
        $district = \App\Models\GeoDistrict::create(['division_id' => $division->id, 'name_en' => 'Dhaka']);

        $this->actingAs($user)->post("/admin/students/{$student->id}/addresses", [
            'type' => 'present', 'division_id' => $division->id, 'district_id' => $district->id, 'line' => 'House 1',
        ])->assertRedirect();
        $this->assertSame(1, $student->addresses()->count());

        // District from another division rejected.
        $other = \App\Models\GeoDivision::create(['code' => 'CHA', 'name_en' => 'Chattogram']);
        $badDistrict = \App\Models\GeoDistrict::create(['division_id' => $other->id, 'name_en' => 'Chattogram']);
        $this->actingAs($user)->post("/admin/students/{$student->id}/addresses", [
            'type' => 'permanent', 'division_id' => $division->id, 'district_id' => $badDistrict->id,
        ])->assertSessionHasErrors('district_id');
    }

    public function test_transfer_request_and_approval(): void
    {
        ['year' => $year, 'program' => $program, 'class' => $class] = $this->makeEnrollmentContext();
        $student = $this->makeStudent('TRF1');
        $enrollment = StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'active', 'started_on' => '2026-01-15',
        ]);
        $manager = $this->userWithPermissions(['students.manage'], $this->campusA->id);

        // campusB is outside the manager's scope → forbidden.
        $this->actingAs($manager)->post("/admin/students/{$student->id}/transfers", [
            'from_enrollment_id' => $enrollment->id,
            'to_campus_id' => $this->campusB->id,
        ])->assertForbidden();

        $this->assertSame(0, $student->transfers()->count());
    }

    public function test_transfer_approval_updates_enrollment(): void
    {
        ['year' => $year, 'program' => $program, 'class' => $class] = $this->makeEnrollmentContext();
        $student = $this->makeStudent('TRF2');
        $enrollment = StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'active', 'started_on' => '2026-01-15',
        ]);
        $manager = $this->userWithPermissions(['students.manage'], $this->campusA->id);
        $manager->campusAssignments()->create(['campus_id' => $this->campusB->id, 'access_level' => 'member']);

        $this->actingAs($manager)->post("/admin/students/{$student->id}/transfers", [
            'from_enrollment_id' => $enrollment->id,
            'to_campus_id' => $this->campusB->id,
        ])->assertRedirect();

        $transfer = $student->transfers()->firstOrFail();
        $this->actingAs($manager)->post("/admin/students/{$student->id}/transfers/{$transfer->id}", [
            'decision' => 'approved',
        ])->assertRedirect();

        $this->assertSame('completed', $transfer->fresh()->status);
        $this->assertSame($this->campusB->id, $enrollment->fresh()->campus_id);
        $this->assertSame(1, $enrollment->statusHistories()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'student.transfer_approved']);
    }

    public function test_enrollment_subject_sync_validates_curriculum(): void
    {
        ['year' => $year, 'level' => $level, 'program' => $program, 'class' => $class] = $this->makeEnrollmentContext();
        $student = $this->makeStudent('SUBJ1');
        $enrollment = StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'active', 'started_on' => '2026-01-15',
        ]);
        $manager = $this->userWithPermissions(['enrollments.manage'], $this->campusA->id);

        // Link curriculum version to the program.
        $curriculum = \App\Models\Curriculum::create(['code' => 'c1', 'name_en' => 'C1']);
        $version = \App\Models\CurriculumVersion::create(['curriculum_id' => $curriculum->id, 'version' => '1']);
        $program->update(['curriculum_version_id' => $version->id]);
        $s1 = \App\Models\Subject::create(['code' => 'M1', 'name_en' => 'Math']);
        $s2 = \App\Models\Subject::create(['code' => 'E1', 'name_en' => 'English']);
        $outside = \App\Models\Subject::create(['code' => 'X1', 'name_en' => 'Outside']);
        \App\Models\CurriculumSubject::create(['curriculum_version_id' => $version->id, 'subject_id' => $s1->id, 'education_level_id' => $level->id]);
        \App\Models\CurriculumSubject::create(['curriculum_version_id' => $version->id, 'subject_id' => $s2->id, 'education_level_id' => $level->id]);

        $this->actingAs($manager)->post("/admin/enrollments/{$enrollment->id}/subjects", [
            'subjects' => [$s1->id, $s2->id], 'optional' => [$s2->id],
        ])->assertRedirect();

        $this->assertSame(2, $enrollment->subjects()->count());
        $this->assertFalse((bool) $enrollment->subjects()->where('subject_id', $s1->id)->first()->is_optional);
        $this->assertTrue((bool) $enrollment->subjects()->where('subject_id', $s2->id)->first()->is_optional);

        // Subject outside the curriculum rejected.
        $this->actingAs($manager)->post("/admin/enrollments/{$enrollment->id}/subjects", [
            'subjects' => [$outside->id],
        ])->assertSessionHasErrors('subjects.0');
    }
}
