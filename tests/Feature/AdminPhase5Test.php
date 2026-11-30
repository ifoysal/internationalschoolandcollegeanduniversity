<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Designation;
use App\Models\EducationLevel;
use App\Models\Employee;
use App\Models\Institution;
use App\Models\InstitutionSetting;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPhase5Test extends TestCase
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

    private function makeEmployee(string $campusId, string $no = 'EMP001'): Employee
    {
        return Employee::create([
            'campus_id' => $campusId, 'employee_no' => $no, 'status' => 'active',
        ]);
    }

    public function test_designation_crud(): void
    {
        $admin = $this->userWithPermissions(['employees.view', 'employees.manage']);

        $this->actingAs($admin)->post('/admin/designations', [
            'code' => 'LECT', 'name_en' => 'Lecturer', 'name_bn' => 'লেকচারার', 'status' => 'active',
        ])->assertRedirect(route('admin.designations.index'));

        $designation = Designation::where('code', 'LECT')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['action' => 'designation.create', 'subject_id' => $designation->id]);

        $this->actingAs($admin)->put("/admin/designations/{$designation->id}", [
            'code' => 'LECT', 'name_en' => 'Senior Lecturer', 'status' => 'inactive',
        ])->assertRedirect(route('admin.designations.index'));

        $this->assertSame('Senior Lecturer', $designation->fresh()->name_en);
        $this->assertSame('inactive', $designation->fresh()->status);
    }

    public function test_employee_store_scoped_and_shows_assignments(): void
    {
        $manager = $this->userWithPermissions(['employees.view', 'employees.manage'], $this->campusA->id);
        $dept = Department::create(['campus_id' => $this->campusA->id, 'code' => 'D', 'name_en' => 'Dept']);
        $designation = Designation::create(['code' => 'P', 'name_en' => 'Professor', 'status' => 'active']);

        // Out-of-scope campus rejected.
        $this->actingAs($manager)->post('/admin/employees', [
            'campus_id' => $this->campusB->id, 'employee_no' => 'E-B', 'status' => 'active',
        ])->assertForbidden();

        $this->actingAs($manager)->post('/admin/employees', [
            'campus_id' => $this->campusA->id, 'employee_no' => 'E-1',
            'department_id' => $dept->id, 'designation_id' => $designation->id,
            'joined_on' => '2026-01-15', 'status' => 'active',
        ])->assertRedirect(route('admin.employees.index'));

        $employee = Employee::where('employee_no', 'E-1')->firstOrFail();
        $this->assertSame($dept->id, $employee->department_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'employee.create', 'subject_id' => $employee->id]);

        // Scoped manager cannot view an employee in campus B.
        $empB = $this->makeEmployee($this->campusB->id, 'E-B2');
        $this->actingAs($manager)->get("/admin/employees/{$empB->id}")->assertForbidden();

        $this->actingAs($manager)->get("/admin/employees/{$employee->id}")
            ->assertOk()->assertSee('E-1')->assertSee('Dept');
    }

    public function test_teacher_assignment_store_and_scope_rules(): void
    {
        $manager = $this->userWithPermissions(['teaching.view', 'teaching.manage'], $this->campusA->id);

        $level = EducationLevel::create(['code' => 'sec', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $program = Program::create([
            'campus_id' => $this->campusA->id, 'education_level_id' => $level->id,
            'code' => 'SCI', 'name_en' => 'Science', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 9', 'sequence' => 9,
        ]);
        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $section = Section::create([
            'class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A', 'status' => 'active',
        ]);
        $subject = Subject::create(['code' => 'MAT', 'name_en' => 'Mathematics']);
        $employee = $this->makeEmployee($this->campusA->id);

        // Employee from campus B cannot be assigned under campus A.
        $empB = $this->makeEmployee($this->campusB->id, 'E-B3');
        $this->actingAs($manager)->post('/admin/teacher-assignments', [
            'campus_id' => $this->campusA->id, 'academic_year_id' => $year->id,
            'employee_id' => $empB->id, 'class_id' => $class->id,
            'subject_id' => $subject->id, 'role' => 'subject_teacher', 'status' => 'active',
        ])->assertSessionHasErrors();

        $this->actingAs($manager)->post('/admin/teacher-assignments', [
            'campus_id' => $this->campusA->id, 'academic_year_id' => $year->id,
            'employee_id' => $employee->id, 'class_id' => $class->id,
            'section_id' => $section->id, 'subject_id' => $subject->id,
            'role' => 'subject_teacher', 'status' => 'active',
        ])->assertRedirect(route('admin.teacher-assignments.index'));

        $assignment = TeacherAssignment::firstOrFail();
        $this->assertSame($section->id, $assignment->section_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'teacher_assignment.create', 'subject_id' => $assignment->id]);

        // Section from another class rejected.
        $otherClass = SchoolClass::create([
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 10', 'sequence' => 10,
        ]);
        $this->actingAs($manager)->post('/admin/teacher-assignments', [
            'campus_id' => $this->campusA->id, 'academic_year_id' => $year->id,
            'employee_id' => $employee->id, 'class_id' => $otherClass->id,
            'section_id' => $section->id, 'subject_id' => $subject->id,
            'role' => 'subject_teacher', 'status' => 'active',
        ])->assertSessionHasErrors();

        // Delete removes it.
        $this->actingAs($manager)->delete("/admin/teacher-assignments/{$assignment->id}")
            ->assertRedirect(route('admin.teacher-assignments.index'));
        $this->assertDatabaseMissing('teacher_assignments', ['id' => $assignment->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'teacher_assignment.delete', 'subject_id' => $assignment->id]);
    }

    public function test_attendance_session_mark_and_close(): void
    {
        $manager = $this->userWithPermissions(['attendance.view', 'attendance.manage'], $this->campusA->id);

        $level = EducationLevel::create(['code' => 'sec2', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $program = Program::create([
            'campus_id' => $this->campusA->id, 'education_level_id' => $level->id,
            'code' => 'SCI2', 'name_en' => 'Science', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 9', 'sequence' => 9,
        ]);
        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $section = Section::create([
            'class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A', 'status' => 'active',
        ]);

        $student = \App\Models\Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'S-1', 'status' => 'active',
        ]);
        \App\Models\StudentProfile::create(['student_id' => $student->id, 'name_en' => 'Rahim Uddin']);
        $enrollment = \App\Models\StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'section_id' => $section->id,
            'status' => 'active', 'started_on' => '2026-01-05',
        ]);

        // Section from campus B's class cannot host a session under campus A.
        $classB = SchoolClass::create([
            'campus_id' => $this->campusB->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'B Class', 'sequence' => 1,
        ]);
        $sectionB = Section::create([
            'class_id' => $classB->id, 'academic_year_id' => $year->id, 'name' => 'B', 'status' => 'active',
        ]);
        $this->actingAs($manager)->post('/admin/attendance', [
            'campus_id' => $this->campusA->id, 'section_id' => $sectionB->id,
            'session_date' => '2026-02-01',
        ])->assertSessionHasErrors('section_id');

        $this->actingAs($manager)->post('/admin/attendance', [
            'campus_id' => $this->campusA->id, 'section_id' => $section->id,
            'session_date' => '2026-02-01',
        ])->assertRedirect();

        $session = \App\Models\AttendanceSession::firstOrFail();
        $this->assertSame('open', $session->status);

        // Mark attendance.
        $this->actingAs($manager)->put("/admin/attendance/{$session->id}", [
            'marks' => [$enrollment->id => 'present'],
        ])->assertRedirect(route('admin.attendance.show', $session));

        $this->assertDatabaseHas('student_attendance', [
            'session_id' => $session->id, 'enrollment_id' => $enrollment->id, 'status' => 'present',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance_session.update', 'subject_id' => $session->id]);

        // Close it; further edits are blocked.
        $this->actingAs($manager)->post("/admin/attendance/{$session->id}/close")
            ->assertRedirect(route('admin.attendance.index'));
        $this->assertSame('closed', $session->fresh()->status);

        $this->actingAs($manager)->put("/admin/attendance/{$session->id}", [
            'marks' => [$enrollment->id => 'absent'],
        ])->assertForbidden();
    }

    public function test_attendance_settings_auto_absent_and_correction_window(): void
    {
        $manager = $this->userWithPermissions(
            ['attendance.view', 'attendance.manage', 'attendance.correct'], $this->campusA->id
        );

        ['section' => $section, 'year' => $year, 'program' => $program, 'class' => $class] = $this->makeSectionFixture();

        $makeEnrollment = function (string $no) use ($year, $program, $class, $section) {
            $student = \App\Models\Student::create([
                'institution_id' => $this->institution->id, 'student_no' => $no, 'status' => 'active',
            ]);
            \App\Models\StudentProfile::create(['student_id' => $student->id, 'name_en' => 'Student '.$no]);

            return \App\Models\StudentEnrollment::create([
                'student_id' => $student->id, 'campus_id' => $this->campusA->id,
                'academic_year_id' => $year->id, 'program_id' => $program->id,
                'class_id' => $class->id, 'section_id' => $section->id,
                'status' => 'active', 'started_on' => '2026-01-05',
            ]);
        };
        $marked = $makeEnrollment('S-M1');
        $unmarked = $makeEnrollment('S-U1');

        InstitutionSetting::create([
            'institution_id' => $this->institution->id,
            'key' => 'attendance_auto_mark_absent', 'value' => '1',
        ]);
        InstitutionSetting::create([
            'institution_id' => $this->institution->id,
            'key' => 'attendance_correction_window_days', 'value' => '7',
        ]);

        // Old session: correction requests outside the window are rejected.
        $oldSession = \App\Models\AttendanceSession::create([
            'campus_id' => $this->campusA->id, 'section_id' => $section->id,
            'session_date' => now()->subDays(10)->toDateString(), 'status' => 'closed',
        ]);
        $oldRecord = \App\Models\StudentAttendance::create([
            'session_id' => $oldSession->id, 'enrollment_id' => $marked->id, 'status' => 'absent',
        ]);
        $this->actingAs($manager)->post("/admin/attendance-records/{$oldRecord->id}/corrections", [
            'new_status' => 'present', 'reason' => 'Was present',
        ])->assertStatus(422);

        // Fresh session: closing auto-marks the unmarked enrollment absent.
        $session = \App\Models\AttendanceSession::create([
            'campus_id' => $this->campusA->id, 'section_id' => $section->id,
            'session_date' => now()->toDateString(), 'status' => 'open',
        ]);
        \App\Models\StudentAttendance::create([
            'session_id' => $session->id, 'enrollment_id' => $marked->id, 'status' => 'present',
        ]);

        $this->actingAs($manager)->post("/admin/attendance/{$session->id}/close")
            ->assertRedirect(route('admin.attendance.index'));

        $this->assertDatabaseHas('student_attendance', [
            'session_id' => $session->id, 'enrollment_id' => $unmarked->id, 'status' => 'absent',
        ]);
        $this->assertSame(2, \App\Models\StudentAttendance::where('session_id', $session->id)->count());

        // Correction inside the window still works.
        $record = \App\Models\StudentAttendance::where('session_id', $session->id)
            ->where('enrollment_id', $marked->id)->firstOrFail();
        $this->actingAs($manager)->post("/admin/attendance-records/{$record->id}/corrections", [
            'new_status' => 'late', 'reason' => 'Arrived late',
        ])->assertRedirect();
    }

    public function test_exam_session_exam_subjects_and_candidates(): void
    {
        $manager = $this->userWithPermissions(['exams.view', 'exams.manage'], $this->campusA->id);

        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $term = \App\Models\AcademicTerm::create([
            'academic_year_id' => $year->id, 'name' => 'Final', 'kind' => 'term',
            'starts_on' => '2026-09-01', 'ends_on' => '2026-12-15', 'sequence' => 2,
        ]);

        // Out-of-scope campus session rejected.
        $this->actingAs($manager)->post('/admin/exam-sessions', [
            'campus_id' => $this->campusB->id, 'academic_year_id' => $year->id,
            'term_id' => $term->id, 'name' => 'X', 'status' => 'draft',
        ])->assertForbidden();

        $this->actingAs($manager)->post('/admin/exam-sessions', [
            'campus_id' => $this->campusA->id, 'academic_year_id' => $year->id,
            'term_id' => $term->id, 'name' => 'Fall Finals', 'status' => 'open',
        ])->assertRedirect();

        $examSession = \App\Models\ExaminationSession::firstOrFail();
        $this->assertSame($this->campusA->id, $examSession->campus_id);

        // Term from another year rejected.
        $otherYear = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2027',
            'starts_on' => '2027-01-01', 'ends_on' => '2027-12-31',
        ]);
        $this->actingAs($manager)->post('/admin/exam-sessions', [
            'campus_id' => $this->campusA->id, 'academic_year_id' => $otherYear->id,
            'term_id' => $term->id, 'name' => 'Bad', 'status' => 'draft',
        ])->assertSessionHasErrors('term_id');

        // Create exam under the session.
        $examType = \App\Models\ExamType::create(['code' => 'FINAL', 'name_en' => 'Final']);
        $level = EducationLevel::create(['code' => 'deg2', 'name_en' => 'Degree', 'category' => 'higher']);
        $program = Program::create([
            'campus_id' => $this->campusA->id, 'education_level_id' => $level->id,
            'code' => 'BBA', 'name_en' => 'BBA', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Year 1', 'sequence' => 1,
        ]);
        $subject = Subject::create(['code' => 'ACC', 'name_en' => 'Accounting']);

        $this->actingAs($manager)->post("/admin/exam-sessions/{$examSession->id}/exams", [
            'exam_type_id' => $examType->id, 'name' => 'Accounting Final',
            'class_id' => $class->id, 'status' => 'scheduled',
        ])->assertRedirect();

        $exam = \App\Models\Exam::firstOrFail();
        $this->assertSame($examSession->id, $exam->session_id);
        $this->assertDatabaseHas('audit_logs', ['action' => 'exam.create', 'subject_id' => $exam->id]);

        // Add subject to exam.
        $this->actingAs($manager)->post("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/subjects", [
            'subject_id' => $subject->id, 'scheduled_at' => '2026-12-10 09:00',
        ])->assertRedirect(route('admin.exams.show', [$examSession, $exam]));
        $this->assertDatabaseHas('exam_subjects', ['exam_id' => $exam->id, 'subject_id' => $subject->id]);

        // Duplicate subject rejected.
        $this->actingAs($manager)->post("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/subjects", [
            'subject_id' => $subject->id,
        ])->assertSessionHasErrors('subject_id');

        // Generate candidates from active enrollments in the exam's class+year.
        $student = \App\Models\Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'S-EX', 'status' => 'active',
        ]);
        \App\Models\StudentProfile::create(['student_id' => $student->id, 'name_en' => 'Exam Candidate']);
        $enrollment = \App\Models\StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'active', 'started_on' => '2026-01-05',
        ]);
        // Inactive enrollment in same class is excluded.
        $student2 = \App\Models\Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'S-EX2', 'status' => 'active',
        ]);
        \App\Models\StudentEnrollment::create([
            'student_id' => $student2->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'withdrawn', 'started_on' => '2026-01-05',
        ]);

        $this->actingAs($manager)->post("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/candidates/generate")
            ->assertRedirect(route('admin.exams.show', [$examSession, $exam]));

        $this->assertSame(1, \App\Models\ExamCandidate::count());
        $this->assertDatabaseHas('exam_candidates', ['exam_id' => $exam->id, 'enrollment_id' => $enrollment->id]);

        // Re-running does not duplicate.
        $this->actingAs($manager)->post("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/candidates/generate");
        $this->assertSame(1, \App\Models\ExamCandidate::count());

        // Exam detail renders.
        $this->actingAs($manager)->get("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}")
            ->assertOk()->assertSee('Accounting Final')->assertSee('Exam Candidate');
    }

    public function test_mark_entry_sheet_save_and_submit(): void
    {
        $entry = $this->userWithPermissions(['marks.enter', 'exams.view', 'exams.manage'], $this->campusA->id);
        $moderator = $this->userWithPermissions(['marks.moderate'], $this->campusA->id);

        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $term = \App\Models\AcademicTerm::create([
            'academic_year_id' => $year->id, 'name' => 'Final', 'kind' => 'term', 'sequence' => 1,
        ]);
        $examSession = \App\Models\ExaminationSession::create([
            'campus_id' => $this->campusA->id, 'academic_year_id' => $year->id,
            'term_id' => $term->id, 'name' => 'Exams', 'status' => 'open',
        ]);

        // Scheme with two components.
        $curriculum = \App\Models\Curriculum::create(['code' => 'cur', 'name_en' => 'Curriculum']);
        $version = \App\Models\CurriculumVersion::create(['curriculum_id' => $curriculum->id, 'version' => '1']);
        $scheme = \App\Models\AssessmentScheme::create([
            'curriculum_version_id' => $version->id, 'name' => 'Standard',
        ]);
        $c1 = \App\Models\AssessmentComponent::create([
            'scheme_id' => $scheme->id, 'name' => 'Written', 'type' => 'exam',
            'max_marks' => 80, 'pass_marks' => 26,
        ]);
        $c2 = \App\Models\AssessmentComponent::create([
            'scheme_id' => $scheme->id, 'name' => 'Viva', 'type' => 'other',
            'max_marks' => 20, 'pass_marks' => 7,
        ]);

        $examType = \App\Models\ExamType::create(['code' => 'MID', 'name_en' => 'Midterm']);
        $level = EducationLevel::create(['code' => 'deg3', 'name_en' => 'Degree', 'category' => 'higher']);
        $program = Program::create([
            'campus_id' => $this->campusA->id, 'education_level_id' => $level->id,
            'code' => 'BBA3', 'name_en' => 'BBA', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Y1', 'sequence' => 1,
        ]);
        $subject = Subject::create(['code' => 'FIN', 'name_en' => 'Finance']);
        $exam = \App\Models\Exam::create([
            'session_id' => $examSession->id, 'exam_type_id' => $examType->id,
            'class_id' => $class->id, 'scheme_id' => $scheme->id,
            'name' => 'Finance Mid', 'status' => 'ongoing',
        ]);

        // Add subject — scheme components auto-attach.
        $this->actingAs($entry)->post("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/subjects", [
            'subject_id' => $subject->id,
        ]);
        $examSubject = \App\Models\ExamSubject::firstOrFail();
        $this->assertSame(2, $examSubject->components()->count());

        // Candidate.
        $student = \App\Models\Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'S-M', 'status' => 'active',
        ]);
        $enrollment = \App\Models\StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'status' => 'active', 'started_on' => '2026-01-05',
        ]);
        $candidate = \App\Models\ExamCandidate::create([
            'exam_id' => $exam->id, 'enrollment_id' => $enrollment->id,
        ]);

        // Sheet renders with grid.
        $this->actingAs($entry)->get("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/subjects/{$examSubject->id}/marks")
            ->assertOk()->assertSee('Written')->assertSee('Viva');

        // Save marks: entered written 70, absent viva.
        $this->actingAs($entry)->put("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/subjects/{$examSubject->id}/marks", [
            'statuses' => [$candidate->id => 'entered'],
            'marks' => [$candidate->id => [$c1->id => 70, $c2->id => 15]],
        ])->assertRedirect();

        $this->assertDatabaseHas('mark_entries', [
            'candidate_id' => $candidate->id, 'exam_subject_id' => $examSubject->id,
            'component_id' => $c1->id, 'marks' => 70, 'mark_status' => 'entered',
        ]);

        // Marks above max rejected.
        $this->actingAs($entry)->put("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/subjects/{$examSubject->id}/marks", [
            'statuses' => [$candidate->id => 'entered'],
            'marks' => [$candidate->id => [$c1->id => 999]],
        ])->assertSessionHasErrors();

        // Submit sheet.
        $this->actingAs($entry)->post("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/subjects/{$examSubject->id}/marks/submit")
            ->assertRedirect();
        $this->assertDatabaseHas('mark_submissions', [
            'exam_subject_id' => $examSubject->id, 'status' => 'submitted',
        ]);

        // Moderation requires marks.moderate — entry user is forbidden.
        $this->actingAs($entry)->post("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/subjects/{$examSubject->id}/marks/moderate", [
            'delta' => 2, 'reason' => 'Recheck',
        ])->assertForbidden();

        $this->actingAs($moderator)->post("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/subjects/{$examSubject->id}/marks/moderate", [
            'delta' => 2, 'reason' => 'Recheck',
        ])->assertRedirect();
        $this->assertDatabaseHas('mark_moderations', [
            'exam_subject_id' => $examSubject->id, 'delta' => 2, 'reason' => 'Recheck',
        ]);
    }

    public function test_result_calculation_and_publication(): void
    {
        $calculator = $this->userWithPermissions(['exams.manage', 'exams.view', 'results.view'], $this->campusA->id);
        $approver = $this->userWithPermissions(['results.approve'], $this->campusA->id);

        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $term = \App\Models\AcademicTerm::create([
            'academic_year_id' => $year->id, 'name' => 'Final', 'kind' => 'term', 'sequence' => 1,
        ]);
        $examSession = \App\Models\ExaminationSession::create([
            'campus_id' => $this->campusA->id, 'academic_year_id' => $year->id,
            'term_id' => $term->id, 'name' => 'Exams', 'status' => 'open',
        ]);

        $curriculum = \App\Models\Curriculum::create(['code' => 'cur2', 'name_en' => 'Curriculum2']);
        $version = \App\Models\CurriculumVersion::create(['curriculum_id' => $curriculum->id, 'version' => '1']);
        $scheme = \App\Models\AssessmentScheme::create(['curriculum_version_id' => $version->id, 'name' => 'Std']);
        $component = \App\Models\AssessmentComponent::create([
            'scheme_id' => $scheme->id, 'name' => 'Written', 'type' => 'exam',
            'max_marks' => 100, 'pass_marks' => 33,
        ]);

        // Grading scale bound to the same curriculum version: 80+ A(5), 40-79 B(3), <40 F(0).
        $scale = \App\Models\GradingScale::create(['name' => 'Scale', 'curriculum_version_id' => $version->id]);
        $scaleVersion = \App\Models\GradingScaleVersion::create([
            'grading_scale_id' => $scale->id, 'version' => '1', 'effective_from' => '2026-01-01',
        ]);
        \App\Models\GradingScaleRule::create(['version_id' => $scaleVersion->id, 'min_percent' => 80, 'max_percent' => 100, 'letter' => 'A', 'grade_point' => 5]);
        \App\Models\GradingScaleRule::create(['version_id' => $scaleVersion->id, 'min_percent' => 40, 'max_percent' => 79.99, 'letter' => 'B', 'grade_point' => 3]);
        \App\Models\GradingScaleRule::create(['version_id' => $scaleVersion->id, 'min_percent' => 0, 'max_percent' => 39.99, 'letter' => 'F', 'grade_point' => 0]);

        $examType = \App\Models\ExamType::create(['code' => 'FIN2', 'name_en' => 'Final']);
        $level = EducationLevel::create(['code' => 'deg4', 'name_en' => 'Degree', 'category' => 'higher']);
        $program = Program::create([
            'campus_id' => $this->campusA->id, 'education_level_id' => $level->id,
            'code' => 'BBA4', 'name_en' => 'BBA', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Y1', 'sequence' => 1,
        ]);
        $subject = Subject::create(['code' => 'ECON', 'name_en' => 'Economics']);
        $exam = \App\Models\Exam::create([
            'session_id' => $examSession->id, 'exam_type_id' => $examType->id,
            'class_id' => $class->id, 'scheme_id' => $scheme->id,
            'name' => 'Economics Final', 'status' => 'completed',
        ]);
        $examSubject = \App\Models\ExamSubject::create(['exam_id' => $exam->id, 'subject_id' => $subject->id]);
        \App\Models\ExamAssessmentComponent::create([
            'exam_subject_id' => $examSubject->id, 'component_id' => $component->id,
            'max_marks' => 100, 'pass_marks' => 33,
        ]);

        $institutionId = $this->institution->id;
        $campusAId = $this->campusA->id;
        $mkCandidate = function (string $no) use ($exam, $class, $program, $year, $institutionId, $campusAId) {
            $student = \App\Models\Student::create([
                'institution_id' => $institutionId, 'student_no' => $no, 'status' => 'active',
            ]);
            $enrollment = \App\Models\StudentEnrollment::create([
                'student_id' => $student->id, 'campus_id' => $campusAId,
                'academic_year_id' => $year->id, 'program_id' => $program->id,
                'class_id' => $class->id, 'status' => 'active', 'started_on' => '2026-01-05',
            ]);

            return \App\Models\ExamCandidate::create(['exam_id' => $exam->id, 'enrollment_id' => $enrollment->id]);
        };
        $passCandidate = $mkCandidate('S-P');
        $failCandidate = $mkCandidate('S-F');

        \App\Models\MarkEntry::create([
            'candidate_id' => $passCandidate->id, 'exam_subject_id' => $examSubject->id,
            'component_id' => $component->id, 'marks' => 85, 'mark_status' => 'entered',
        ]);
        \App\Models\MarkEntry::create([
            'candidate_id' => $failCandidate->id, 'exam_subject_id' => $examSubject->id,
            'component_id' => $component->id, 'marks' => 20, 'mark_status' => 'entered',
        ]);

        // Publish before calculate rejected.
        $this->actingAs($approver)->post("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/results/publish")
            ->assertStatus(422);

        $this->actingAs($calculator)->post("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/results/calculate")
            ->assertRedirect();

        $passResult = \App\Models\StudentSubjectResult::where('candidate_id', $passCandidate->id)->firstOrFail();
        $this->assertSame('A', $passResult->letter);
        $this->assertSame('5.00', \App\Models\StudentExamResult::where('candidate_id', $passCandidate->id)->value('gpa'));
        $this->assertSame('pass', \App\Models\StudentExamResult::where('candidate_id', $passCandidate->id)->value('result_status'));

        $failResult = \App\Models\StudentSubjectResult::where('candidate_id', $failCandidate->id)->firstOrFail();
        $this->assertSame('F', $failResult->letter);
        $this->assertFalse((bool) $failResult->is_pass);
        $this->assertSame('fail', \App\Models\StudentExamResult::where('candidate_id', $failCandidate->id)->value('result_status'));

        // Publish.
        $this->actingAs($approver)->post("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/results/publish")
            ->assertRedirect();
        $this->assertDatabaseHas('result_publications', ['exam_id' => $exam->id]);

        // Results page renders.
        $this->actingAs($calculator)->get("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/results")
            ->assertOk()->assertSee('Published');

        // Published results are immutable — recalculation is rejected;
        // amendments must go through the correction workflow.
        $this->actingAs($calculator)->post("/admin/exam-sessions/{$examSession->id}/exams/{$exam->id}/results/calculate")
            ->assertStatus(422);
    }

    public function test_class_routine_and_periods(): void
    {
        $manager = $this->userWithPermissions(['teaching.view', 'teaching.manage'], $this->campusA->id);

        $level = EducationLevel::create(['code' => 'sec5', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $program = Program::create([
            'campus_id' => $this->campusA->id, 'education_level_id' => $level->id,
            'code' => 'SCI5', 'name_en' => 'Science', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 9', 'sequence' => 9,
        ]);
        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $section = Section::create([
            'class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A', 'status' => 'active',
        ]);
        $subject = Subject::create(['code' => 'PHY', 'name_en' => 'Physics']);
        $employee = $this->makeEmployee($this->campusA->id);

        // Section must match campus AND year.
        $year2 = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2027',
            'starts_on' => '2027-01-01', 'ends_on' => '2027-12-31',
        ]);
        $this->actingAs($manager)->post('/admin/routines', [
            'campus_id' => $this->campusA->id, 'academic_year_id' => $year2->id,
            'section_id' => $section->id, 'name' => 'Wrong year',
        ])->assertSessionHasErrors('section_id');

        $this->actingAs($manager)->post('/admin/routines', [
            'campus_id' => $this->campusA->id, 'academic_year_id' => $year->id,
            'section_id' => $section->id, 'name' => 'Morning',
        ])->assertRedirect();

        $routine = \App\Models\ClassRoutine::firstOrFail();

        // Add a period.
        $this->actingAs($manager)->post("/admin/routines/{$routine->id}/periods", [
            'weekday' => 3, 'period_no' => 1, 'subject_id' => $subject->id,
            'employee_id' => $employee->id, 'starts_at' => '08:00', 'ends_at' => '08:45',
        ])->assertRedirect(route('admin.routines.show', $routine));
        $this->assertDatabaseHas('routine_periods', ['routine_id' => $routine->id, 'weekday' => 3, 'period_no' => 1]);

        // Duplicate slot rejected.
        $this->actingAs($manager)->post("/admin/routines/{$routine->id}/periods", [
            'weekday' => 3, 'period_no' => 1, 'subject_id' => $subject->id,
        ])->assertSessionHasErrors('period_no');

        // Employee from another campus rejected.
        $empB = $this->makeEmployee($this->campusB->id, 'E-B9');
        $this->actingAs($manager)->post("/admin/routines/{$routine->id}/periods", [
            'weekday' => 4, 'period_no' => 1, 'employee_id' => $empB->id,
        ])->assertSessionHasErrors('employee_id');

        // Timetable renders.
        $this->actingAs($manager)->get("/admin/routines/{$routine->id}")
            ->assertOk()->assertSee('Physics')->assertSee('Monday');
    }

    public function test_leave_type_application_and_approval(): void
    {
        $hr = $this->userWithPermissions(['leave.view', 'leave.manage', 'leave.apply', 'leave.approve'], $this->campusA->id);
        $employee = $this->makeEmployee($this->campusA->id);

        // Leave type (global).
        $this->actingAs($hr)->post('/admin/leave-types', [
            'code' => 'CL', 'name_en' => 'Casual Leave', 'is_paid' => '1', 'max_days' => 10,
        ])->assertRedirect(route('admin.leave-types.index'));
        $type = \App\Models\LeaveType::where('code', 'CL')->firstOrFail();
        $this->assertTrue($type->is_paid);

        // Application on behalf of the employee's linked user (employee has no user — applicant required).
        $applicant = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);
        $this->actingAs($hr)->post('/admin/leave-applications', [
            'applicant_user_id' => $applicant->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'from_date' => '2026-03-01', 'to_date' => '2026-03-03',
            'reason' => 'Family event',
        ])->assertRedirect(route('admin.leave-applications.index'));

        $application = \App\Models\LeaveApplication::firstOrFail();
        $this->assertSame('pending', $application->status);

        // Backwards date range rejected.
        $this->actingAs($hr)->post('/admin/leave-applications', [
            'applicant_user_id' => $applicant->id,
            'leave_type_id' => $type->id,
            'from_date' => '2026-03-10', 'to_date' => '2026-03-05',
        ])->assertSessionHasErrors('to_date');

        // Approve.
        $this->actingAs($hr)->post("/admin/leave-applications/{$application->id}/decide", [
            'decision' => 'approved', 'note' => 'Enjoy',
        ])->assertRedirect(route('admin.leave-applications.show', $application));

        $this->assertSame('approved', $application->fresh()->status);
        $this->assertDatabaseHas('leave_approvals', [
            'application_id' => $application->id, 'decision' => 'approved',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'leave.approved', 'subject_id' => $application->id]);

        // Second decision blocked.
        $this->actingAs($hr)->post("/admin/leave-applications/{$application->id}/decide", [
            'decision' => 'rejected',
        ])->assertForbidden();
    }

    public function test_attendance_correction_request_and_approval(): void
    {
        $manager = $this->userWithPermissions(['attendance.view', 'attendance.manage', 'attendance.correct'], $this->campusA->id);
        $approver = $this->userWithPermissions(['attendance.view', 'attendance.approve'], $this->campusA->id);

        $level = EducationLevel::create(['code' => 'sec2', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $program = Program::create([
            'campus_id' => $this->campusA->id, 'education_level_id' => $level->id,
            'code' => 'SCI2', 'name_en' => 'Science', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 9', 'sequence' => 9,
        ]);
        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $section = Section::create([
            'class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A', 'status' => 'active',
        ]);
        $student = \App\Models\Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'S-1', 'status' => 'active',
        ]);
        $enrollment = \App\Models\StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'section_id' => $section->id,
            'status' => 'active', 'started_on' => '2026-01-05',
        ]);
        $session = \App\Models\AttendanceSession::create([
            'campus_id' => $this->campusA->id, 'section_id' => $section->id,
            'session_date' => '2026-02-01', 'status' => 'closed',
        ]);
        $record = \App\Models\StudentAttendance::create([
            'session_id' => $session->id, 'enrollment_id' => $enrollment->id, 'status' => 'absent',
        ]);

        // Requester without attendance.correct cannot file a correction.
        $viewer = $this->userWithPermissions(['attendance.view'], $this->campusA->id);
        $this->actingAs($viewer)->post("/admin/attendance-records/{$record->id}/corrections", [
            'new_status' => 'present', 'reason' => 'Was present',
        ])->assertForbidden();

        // Manager requests correction; a pending record is created.
        $this->actingAs($manager)->post("/admin/attendance-records/{$record->id}/corrections", [
            'new_status' => 'present', 'reason' => 'Student was present, mark was wrong',
        ])->assertRedirect();
        $correction = \App\Models\AttendanceCorrection::firstOrFail();
        $this->assertSame('pending', $correction->status);
        $this->assertSame('absent', $correction->old_status);
        $this->assertSame('present', $correction->new_status);

        // Approver cannot decide twice; record updates on approval.
        $this->actingAs($approver)->post("/admin/attendance-corrections/{$correction->id}/decide", [
            'decision' => 'approved', 'note' => 'Verified with class teacher',
        ])->assertRedirect();
        $this->assertSame('approved', $correction->fresh()->status);
        $this->assertSame('present', $record->fresh()->status);
        $this->assertDatabaseHas('attendance_correction_approvals', [
            'correction_id' => $correction->id, 'decision' => 'approved',
        ]);

        $this->actingAs($approver)->post("/admin/attendance-corrections/{$correction->id}/decide", [
            'decision' => 'rejected',
        ])->assertForbidden();

        // Closed session remains viewable by attendance.view users.
        $this->actingAs($viewer)->get("/admin/attendance/{$session->id}")->assertOk();
    }

    public function test_employee_attendance_upsert_and_scope(): void
    {
        $manager = $this->userWithPermissions(['attendance.view', 'attendance.manage'], $this->campusA->id);
        $employeeA = $this->makeEmployee($this->campusA->id, 'E-A1');
        $employeeB = $this->makeEmployee($this->campusB->id, 'E-B1');

        // Out-of-scope employee is rejected.
        $this->actingAs($manager)->post('/admin/employee-attendance', [
            'employee_id' => $employeeB->id, 'date' => '2026-03-01', 'status' => 'present',
        ])->assertForbidden();

        // Upsert creates then updates the same employee+date row.
        $this->actingAs($manager)->post('/admin/employee-attendance', [
            'employee_id' => $employeeA->id, 'date' => '2026-03-01',
            'in_at' => '09:00', 'out_at' => '17:00', 'status' => 'present',
        ])->assertRedirect(route('admin.employee-attendance.index'));
        $this->actingAs($manager)->post('/admin/employee-attendance', [
            'employee_id' => $employeeA->id, 'date' => '2026-03-01',
            'status' => 'half_day',
        ])->assertRedirect();

        $this->assertSame(1, \App\Models\EmployeeAttendance::count());
        $this->assertSame('half_day', \App\Models\EmployeeAttendance::firstOrFail()->status);
        $this->assertSame('2026-03-01', \App\Models\EmployeeAttendance::firstOrFail()->date->toDateString());
        $this->assertDatabaseHas('audit_logs', ['action' => 'employee_attendance.upsert']);

        // Viewer without manage cannot reach the page.
        $viewer = $this->userWithPermissions(['attendance.view'], $this->campusA->id);
        $this->actingAs($viewer)->get('/admin/employee-attendance')->assertForbidden();
    }

    private function makePublishedResultFixture(): array
    {
        $level = EducationLevel::create(['code' => 'sec2', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $program = Program::create([
            'campus_id' => $this->campusA->id, 'education_level_id' => $level->id,
            'code' => 'SCI2', 'name_en' => 'Science', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 9', 'sequence' => 9,
        ]);
        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $term = \App\Models\AcademicTerm::create([
            'academic_year_id' => $year->id, 'name' => 'First Term', 'kind' => 'term',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-05-31', 'sequence' => 1,
        ]);
        $section = Section::create([
            'class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A', 'status' => 'active',
        ]);
        $student = \App\Models\Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'S-9', 'status' => 'active',
        ]);
        \App\Models\StudentProfile::create(['student_id' => $student->id, 'name_en' => 'Karim Ahmed']);
        $enrollment = \App\Models\StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'section_id' => $section->id,
            'status' => 'active', 'started_on' => '2026-01-05',
        ]);
        $examSession = \App\Models\ExaminationSession::create([
            'campus_id' => $this->campusA->id, 'academic_year_id' => $year->id,
            'term_id' => $term->id, 'name' => 'Midterm 2026', 'status' => 'open',
        ]);
        $examType = \App\Models\ExamType::firstOrCreate(['code' => 'MID'], ['name_en' => 'Midterm']);
        $exam = \App\Models\Exam::create([
            'session_id' => $examSession->id, 'exam_type_id' => $examType->id,
            'class_id' => $class->id, 'program_id' => $program->id, 'name' => 'Midterm', 'status' => 'completed',
        ]);
        $candidate = \App\Models\ExamCandidate::create([
            'exam_id' => $exam->id, 'enrollment_id' => $enrollment->id, 'admit_card_no' => 'ADM-1',
        ]);
        $result = \App\Models\StudentExamResult::create([
            'candidate_id' => $candidate->id, 'total_marks' => 300, 'gpa' => 3.0,
            'result_status' => 'pass', 'calc_version' => 'v1',
        ]);
        \App\Models\ResultPublication::create([
            'exam_id' => $exam->id, 'approved_by' => null, 'approved_at' => now(), 'published_at' => now(),
        ]);

        return compact('term', 'examSession', 'exam', 'candidate', 'result', 'enrollment');
    }

    public function test_result_correction_request_and_approval(): void
    {
        ['examSession' => $session, 'exam' => $exam, 'result' => $result] = $this->makePublishedResultFixture();

        $manager = $this->userWithPermissions(['results.view', 'results.correct'], $this->campusA->id);
        $approver = $this->userWithPermissions(['results.view', 'results.approve'], $this->campusA->id);
        $viewer = $this->userWithPermissions(['results.view'], $this->campusA->id);

        $this->actingAs($viewer)->get("/admin/exam-sessions/{$session->id}/exams/{$exam->id}/corrections")->assertOk();

        // Viewer cannot request corrections.
        $this->actingAs($viewer)->post("/admin/exam-sessions/{$session->id}/exams/{$exam->id}/corrections", [
            'student_exam_result_id' => $result->id, 'gpa' => 3.5, 'reason' => 'Recheck',
        ])->assertForbidden();

        // Manager requests a correction.
        $this->actingAs($manager)->post("/admin/exam-sessions/{$session->id}/exams/{$exam->id}/corrections", [
            'student_exam_result_id' => $result->id, 'gpa' => 3.5, 'reason' => 'Moderator revised script',
        ])->assertRedirect();
        $correction = \App\Models\ResultCorrection::firstOrFail();
        $this->assertSame('pending', $correction->status);
        $this->assertSame(3.0, (float) $correction->old_values['gpa']);
        $this->assertSame(3.5, (float) $correction->new_values['gpa']);

        // Approver approves — result updated, approval history written.
        $this->actingAs($approver)->post("/admin/result-corrections/{$correction->id}/decide", [
            'decision' => 'approved', 'note' => 'Verified',
        ])->assertRedirect();
        $this->assertSame('approved', $correction->fresh()->status);
        $this->assertSame('3.50', number_format((float) $result->fresh()->gpa, 2));
        $this->assertDatabaseHas('result_approval_histories', [
            'exam_id' => $exam->id, 'action' => 'result_correction.approved',
        ]);

        // Second decision blocked.
        $this->actingAs($approver)->post("/admin/result-corrections/{$correction->id}/decide", [
            'decision' => 'rejected',
        ])->assertForbidden();
    }

    public function test_semester_results_calculate_and_transcript_issue(): void
    {
        ['term' => $term, 'enrollment' => $enrollment] = $this->makePublishedResultFixture();

        $manager = $this->userWithPermissions(['results.view', 'results.approve'], $this->campusA->id);

        $this->actingAs($manager)->get("/admin/semester-results/{$term->id}")->assertOk();

        // Calculate aggregates published exam GPAs into semester results.
        $this->actingAs($manager)->post("/admin/semester-results/{$term->id}/calculate")
            ->assertRedirect(route('admin.semester-results.index', $term));

        $semester = \App\Models\SemesterResult::where('term_id', $term->id)->firstOrFail();
        $this->assertSame($enrollment->id, $semester->enrollment_id);
        $this->assertSame('3.00', number_format((float) $semester->gpa, 2));
        $this->assertSame('3.00', number_format((float) $semester->cgpa, 2));
        $this->assertSame('very_good', $semester->standing);
        $this->assertDatabaseHas('audit_logs', ['action' => 'semester_results.calculate']);

        // Issue a transcript for the enrollment.
        $this->actingAs($manager)->post('/admin/transcripts', [
            'enrollment_id' => $enrollment->id,
        ])->assertRedirect(route('admin.transcripts.index'));
        $this->assertDatabaseHas('transcript_records', ['enrollment_id' => $enrollment->id]);
        $this->assertNotEmpty(\App\Models\TranscriptRecord::firstOrFail()->document_no);

        // Out-of-scope enrollment cannot get a transcript.
        $enrollmentB = \App\Models\StudentEnrollment::create([
            'student_id' => $enrollment->student_id, 'campus_id' => $this->campusB->id,
            'academic_year_id' => $term->academic_year_id, 'program_id' => $enrollment->program_id,
            'class_id' => $enrollment->class_id, 'section_id' => $enrollment->section_id,
            'status' => 'active', 'started_on' => '2026-01-05',
        ]);
        $this->actingAs($manager)->post('/admin/transcripts', [
            'enrollment_id' => $enrollmentB->id,
        ])->assertForbidden();
    }

    public function test_attendance_device_register_and_csv_import(): void
    {
        $manager = $this->userWithPermissions(['attendance.view', 'attendance.manage'], $this->campusA->id);
        $employee = $this->makeEmployee($this->campusA->id, 'E-100');

        // Register a device.
        $this->actingAs($manager)->post('/admin/attendance-devices', [
            'campus_id' => $this->campusA->id, 'device_type' => 'biometric',
            'vendor' => 'ZKTeco', 'identifier' => 'Device-01', 'status' => 'active',
        ])->assertRedirect(route('admin.attendance-devices.index'));
        $device = \App\Models\AttendanceDevice::firstOrFail();

        // Out-of-scope campus device creation rejected.
        $this->actingAs($manager)->post('/admin/attendance-devices', [
            'campus_id' => $this->campusB->id, 'device_type' => 'rfid', 'status' => 'active',
        ])->assertForbidden();

        // Import CSV punches — one valid row, one unknown employee.
        $payload = "E-100,2026-03-02,09:05,17:10,present\nE-999,2026-03-02,09:00,,\n";
        $this->actingAs($manager)->post("/admin/attendance-devices/{$device->id}/import", [
            'payload' => $payload,
        ])->assertRedirect(route('admin.attendance-devices.index'));

        $this->assertDatabaseHas('employee_attendance', [
            'employee_id' => $employee->id, 'status' => 'present',
        ]);
        $this->assertSame('09:05', \App\Models\EmployeeAttendance::firstOrFail()->in_at);

        $log = \App\Models\AttendanceImportLog::firstOrFail();
        $this->assertSame($device->id, $log->device_id);
        $this->assertSame(1, $log->rows_count);
        $this->assertSame('partial', $log->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance_device.import']);

        // Re-import same day updates rather than duplicating.
        $this->actingAs($manager)->post("/admin/attendance-devices/{$device->id}/import", [
            'payload' => "E-100,2026-03-02,08:55,,half_day\n",
        ])->assertRedirect();
        $this->assertSame(1, \App\Models\EmployeeAttendance::count());
        $this->assertSame('half_day', \App\Models\EmployeeAttendance::firstOrFail()->status);
    }

    private function makeSectionFixture(): array
    {
        $level = EducationLevel::create(['code' => 'sec2', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $program = Program::create([
            'campus_id' => $this->campusA->id, 'education_level_id' => $level->id,
            'code' => 'SCI2', 'name_en' => 'Science', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $this->campusA->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 9', 'sequence' => 9,
        ]);
        $year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31',
        ]);
        $section = Section::create([
            'class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A', 'status' => 'active',
        ]);
        $subject = Subject::create(['code' => 'MAT', 'name_en' => 'Mathematics', 'status' => 'active']);

        return compact('level', 'program', 'class', 'year', 'section', 'subject');
    }

    public function test_homework_and_assignment_lifecycle(): void
    {
        ['section' => $section, 'subject' => $subject, 'class' => $class, 'program' => $program, 'year' => $year] = $this->makeSectionFixture();
        $manager = $this->userWithPermissions(['teaching.view', 'teaching.manage'], $this->campusA->id);

        // Homework for a campus-B section is rejected.
        $classB = SchoolClass::create([
            'campus_id' => $this->campusB->id, 'program_id' => $program->id,
            'education_level_id' => $class->education_level_id, 'name_en' => 'B Class', 'sequence' => 1,
        ]);
        $sectionB = Section::create([
            'class_id' => $classB->id, 'academic_year_id' => $year->id, 'name' => 'B', 'status' => 'active',
        ]);
        $this->actingAs($manager)->post('/admin/homework', [
            'section_id' => $sectionB->id, 'subject_id' => $subject->id,
            'title' => 'HW', 'due_on' => '2026-03-10',
        ])->assertForbidden();

        // Homework CRUD on campus A.
        $this->actingAs($manager)->post('/admin/homework', [
            'section_id' => $section->id, 'subject_id' => $subject->id,
            'title' => 'Chapter 5 exercises', 'due_on' => '2026-03-10',
        ])->assertRedirect(route('admin.homework.index'));
        $homework = \App\Models\Homework::firstOrFail();
        $this->assertSame($section->id, $homework->section_id);

        // Assignment with mismatched campus/section rejected.
        $this->actingAs($manager)->post('/admin/assignments', [
            'campus_id' => $this->campusA->id, 'section_id' => $sectionB->id,
            'subject_id' => $subject->id, 'title' => 'Essay', 'status' => 'published', 'max_marks' => 20,
        ])->assertStatus(422);

        // Valid assignment + submission grading.
        $this->actingAs($manager)->post('/admin/assignments', [
            'campus_id' => $this->campusA->id, 'section_id' => $section->id,
            'subject_id' => $subject->id, 'title' => 'Essay', 'status' => 'published',
            'due_on' => '2026-03-15', 'max_marks' => 20,
        ])->assertRedirect(route('admin.assignments.index'));
        $assignment = \App\Models\Assignment::firstOrFail();

        $student = \App\Models\Student::create([
            'institution_id' => $this->institution->id, 'student_no' => 'S-A1', 'status' => 'active',
        ]);
        $enrollment = \App\Models\StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campusA->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'section_id' => $section->id,
            'status' => 'active', 'started_on' => '2026-01-05',
        ]);

        // Record submission for an enrollment outside the section → rejected.
        $this->actingAs($manager)->post("/admin/assignments/{$assignment->id}/submissions", [
            'enrollment_id' => 'nonexistent', 'marks' => 10, 'status' => 'graded',
        ])->assertStatus(422);

        // Valid submission + grade.
        $this->actingAs($manager)->post("/admin/assignments/{$assignment->id}/submissions", [
            'enrollment_id' => $enrollment->id, 'marks' => 15, 'status' => 'graded',
        ])->assertRedirect(route('admin.assignments.show', $assignment));
        $this->assertDatabaseHas('assignment_submissions', [
            'assignment_id' => $assignment->id, 'enrollment_id' => $enrollment->id,
            'marks' => 15, 'status' => 'graded',
        ]);

        // Marks above max rejected.
        $this->actingAs($manager)->post("/admin/assignments/{$assignment->id}/submissions", [
            'enrollment_id' => $enrollment->id, 'marks' => 99, 'status' => 'graded',
        ])->assertSessionHasErrors('marks');
    }

    public function test_teacher_assignment_lesson_plans_and_materials(): void
    {
        ['section' => $section, 'subject' => $subject, 'class' => $class, 'program' => $program, 'year' => $year] = $this->makeSectionFixture();
        $manager = $this->userWithPermissions(['teaching.view', 'teaching.manage'], $this->campusA->id);
        $employee = $this->makeEmployee($this->campusA->id, 'EMP-T1');

        $this->actingAs($manager)->post('/admin/teacher-assignments', [
            'campus_id' => $this->campusA->id, 'employee_id' => $employee->id,
            'academic_year_id' => $year->id, 'class_id' => $class->id,
            'section_id' => $section->id, 'subject_id' => $subject->id,
            'role' => 'subject_teacher', 'status' => 'active',
        ])->assertRedirect();
        $ta = \App\Models\TeacherAssignment::firstOrFail();

        $this->actingAs($manager)->get("/admin/teacher-assignments/{$ta->id}")->assertOk();

        $this->actingAs($manager)->post("/admin/teacher-assignments/{$ta->id}/lesson-plans", [
            'title' => 'Algebra basics', 'status' => 'published', 'description' => 'Intro',
        ])->assertRedirect(route('admin.teacher-assignments.show', $ta));
        $this->assertDatabaseHas('lesson_plans', ['assignment_id' => $ta->id, 'title' => 'Algebra basics']);

        $this->actingAs($manager)->post("/admin/teacher-assignments/{$ta->id}/materials", [
            'title' => 'Worksheet 1', 'type' => 'pdf',
        ])->assertRedirect();
        $this->assertDatabaseHas('teaching_materials', ['assignment_id' => $ta->id, 'title' => 'Worksheet 1']);

        // Viewer cannot mutate content.
        $viewer = $this->userWithPermissions(['teaching.view'], $this->campusA->id);
        $this->actingAs($viewer)->post("/admin/teacher-assignments/{$ta->id}/lesson-plans", [
            'title' => 'Nope', 'status' => 'draft',
        ])->assertForbidden();
    }
}
