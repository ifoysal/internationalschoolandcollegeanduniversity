<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Designation;
use App\Models\EducationLevel;
use App\Models\Employee;
use App\Models\Institution;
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
}
