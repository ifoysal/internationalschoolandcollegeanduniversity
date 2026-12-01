<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AttendanceSession;
use App\Models\Campus;
use App\Models\EducationLevel;
use App\Models\Employee;
use App\Models\Institution;
use App\Models\Program;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherClassroomTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    private AcademicYear $year;

    private Section $section;

    private Subject $subject;

    private TeacherAssignment $assignment;

    private Program $program;

    private SchoolClass $class;

    private Employee $employee;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Inst', 'status' => 'active']);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'A',
            'name_en' => 'Campus A', 'type' => 'mixed', 'status' => 'active',
        ]);
        $this->year = AcademicYear::create([
            'institution_id' => $this->institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open',
        ]);
        $level = EducationLevel::create(['code' => 'sec', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $this->program = Program::create([
            'campus_id' => $this->campus->id, 'education_level_id' => $level->id,
            'code' => 'HSC', 'name_en' => 'HSC', 'status' => 'active',
        ]);
        $this->class = SchoolClass::create([
            'campus_id' => $this->campus->id, 'program_id' => $this->program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 11', 'sequence' => 1,
        ]);
        $this->section = Section::create([
            'class_id' => $this->class->id, 'academic_year_id' => $this->year->id, 'name' => 'A',
        ]);
        $this->subject = Subject::create(['code' => 'PHY', 'name_en' => 'Physics', 'status' => 'active']);

        $this->teacher = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'), 'status' => 'active',
        ]);
        $this->employee = Employee::create([
            'user_id' => $this->teacher->id, 'campus_id' => $this->campus->id,
            'employee_no' => 'EMP-1', 'status' => 'active',
        ]);
        $this->assignment = TeacherAssignment::create([
            'employee_id' => $this->employee->id, 'campus_id' => $this->campus->id,
            'academic_year_id' => $this->year->id, 'class_id' => $this->class->id,
            'section_id' => $this->section->id, 'subject_id' => $this->subject->id,
            'status' => 'active',
        ]);
    }

    private function enrollStudent(string $no = 'STU-1'): StudentEnrollment
    {
        $student = Student::create([
            'institution_id' => $this->institution->id, 'student_no' => $no, 'status' => 'active',
        ]);

        return StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campus->id,
            'academic_year_id' => $this->year->id, 'program_id' => $this->program->id,
            'class_id' => $this->class->id, 'section_id' => $this->section->id,
            'status' => 'active', 'started_on' => '2026-01-10',
        ]);
    }

    public function test_classes_index_lists_teacher_assignments(): void
    {
        $this->actingAs($this->teacher)->get('/teacher/classes')
            ->assertOk()
            ->assertSee('Class 11')
            ->assertSee('Physics');
    }

    public function test_class_show_displays_roster(): void
    {
        $enrollment = $this->enrollStudent();

        $this->actingAs($this->teacher)->get('/teacher/classes/'.$this->assignment->id)
            ->assertOk()
            ->assertSee($enrollment->student->student_no);
    }

    public function test_other_teacher_cannot_view_class(): void
    {
        $other = User::factory()->create([
            'institution_id' => $this->institution->id, 'status' => 'active',
        ]);
        Employee::create([
            'user_id' => $other->id, 'campus_id' => $this->campus->id,
            'employee_no' => 'EMP-2', 'status' => 'active',
        ]);

        $this->actingAs($other)->get('/teacher/classes/'.$this->assignment->id)->assertNotFound();
    }

    public function test_attendance_lifecycle(): void
    {
        $e1 = $this->enrollStudent('STU-1');
        $e2 = $this->enrollStudent('STU-2');

        $this->actingAs($this->teacher)->post('/teacher/attendance', [
            'teacher_assignment_id' => $this->assignment->id,
            'session_date' => '2026-02-01',
        ])->assertRedirect();

        $session = AttendanceSession::where('section_id', $this->section->id)->firstOrFail();
        $this->assertSame('open', $session->status);
        $this->assertSame($this->employee->id, $session->employee_id);

        $this->actingAs($this->teacher)->put('/teacher/attendance/'.$session->id, [
            'marks' => [$e1->id => 'present', $e2->id => 'absent'],
        ])->assertRedirect();

        $this->assertSame('present', StudentAttendance::where('session_id', $session->id)->where('enrollment_id', $e1->id)->value('status'));
        $this->assertSame('absent', StudentAttendance::where('session_id', $session->id)->where('enrollment_id', $e2->id)->value('status'));

        $this->actingAs($this->teacher)->post('/teacher/attendance/'.$session->id.'/close')
            ->assertRedirect(route('teacher.attendance.index'));
        $this->assertSame('closed', $session->fresh()->status);
    }

    public function test_teacher_cannot_touch_unassigned_section_session(): void
    {
        // Session for the teacher's own subject but created by someone else — allowed.
        $own = AttendanceSession::create([
            'campus_id' => $this->campus->id, 'section_id' => $this->section->id,
            'subject_id' => $this->subject->id, 'session_date' => '2026-02-01', 'status' => 'open',
        ]);
        $this->actingAs($this->teacher)->get('/teacher/attendance/'.$own->id)->assertOk();

        // A session for a subject the teacher does NOT teach is denied.
        $otherSubject = Subject::create(['code' => 'CHEM', 'name_en' => 'Chemistry', 'status' => 'active']);
        $foreign = AttendanceSession::create([
            'campus_id' => $this->campus->id, 'section_id' => $this->section->id,
            'subject_id' => $otherSubject->id, 'session_date' => '2026-02-01', 'status' => 'open',
        ]);
        $this->actingAs($this->teacher)->get('/teacher/attendance/'.$foreign->id)->assertForbidden();

        // A general (subject-less) session needs a class-teacher assignment.
        $general = AttendanceSession::create([
            'campus_id' => $this->campus->id, 'section_id' => $this->section->id,
            'subject_id' => null, 'session_date' => '2026-02-01', 'status' => 'open',
        ]);
        $this->actingAs($this->teacher)->get('/teacher/attendance/'.$general->id)->assertForbidden();
    }

    public function test_attendance_index_scoped_to_teacher_sections(): void
    {
        $this->enrollStudent();
        $this->actingAs($this->teacher)->post('/teacher/attendance', [
            'teacher_assignment_id' => $this->assignment->id,
            'session_date' => now()->toDateString(),
        ]);

        $this->actingAs($this->teacher)->get('/teacher/attendance')
            ->assertOk()
            ->assertSee('Physics');
    }
}
