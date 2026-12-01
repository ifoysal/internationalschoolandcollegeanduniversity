<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\EducationLevel;
use App\Models\Employee;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Institution;
use App\Models\Permission;
use App\Models\Program;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HomeworkSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private Section $section;

    private Subject $subject;

    private Homework $homework;

    private StudentEnrollment $enrollment;

    private User $studentUser;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $institution = Institution::create(['name_en' => 'Inst', 'status' => 'active']);
        $campus = Campus::create([
            'institution_id' => $institution->id, 'code' => 'A',
            'name_en' => 'Campus A', 'type' => 'mixed', 'status' => 'active',
        ]);
        $year = AcademicYear::create([
            'institution_id' => $institution->id, 'name' => '2026',
            'starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open',
        ]);
        $level = EducationLevel::create(['code' => 'sec', 'name_en' => 'Secondary', 'category' => 'secondary']);
        $program = Program::create([
            'campus_id' => $campus->id, 'education_level_id' => $level->id,
            'code' => 'HSC', 'name_en' => 'HSC', 'status' => 'active',
        ]);
        $class = SchoolClass::create([
            'campus_id' => $campus->id, 'program_id' => $program->id,
            'education_level_id' => $level->id, 'name_en' => 'Class 11', 'sequence' => 1,
        ]);
        $this->section = Section::create([
            'class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A',
        ]);
        $this->subject = Subject::create(['code' => 'PHY', 'name_en' => 'Physics', 'status' => 'active']);
        $this->homework = Homework::create([
            'section_id' => $this->section->id, 'subject_id' => $this->subject->id,
            'title' => 'Ch 4 exercises', 'due_on' => '2026-03-01',
        ]);

        $this->studentUser = User::factory()->create([
            'institution_id' => $institution->id,
            'password' => Hash::make('secret-password'), 'status' => 'active',
        ]);
        $student = Student::create([
            'institution_id' => $institution->id, 'student_no' => 'STU-1',
            'user_id' => $this->studentUser->id, 'status' => 'active',
        ]);
        $this->enrollment = StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $campus->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'section_id' => $this->section->id,
            'status' => 'active', 'started_on' => '2026-01-10',
        ]);

        $this->teacher = User::factory()->create([
            'institution_id' => $institution->id, 'status' => 'active',
        ]);
        $employee = Employee::create([
            'user_id' => $this->teacher->id, 'campus_id' => $campus->id,
            'employee_no' => 'EMP-1', 'status' => 'active',
        ]);
        TeacherAssignment::create([
            'employee_id' => $employee->id, 'campus_id' => $campus->id,
            'academic_year_id' => $year->id, 'class_id' => $class->id,
            'section_id' => $this->section->id, 'subject_id' => $this->subject->id,
            'status' => 'active',
        ]);
    }

    public function test_student_can_submit_homework(): void
    {
        $this->actingAs($this->studentUser)
            ->post('/student/homework/'.$this->homework->id.'/submit')
            ->assertRedirect();

        $sub = HomeworkSubmission::where('homework_id', $this->homework->id)
            ->where('enrollment_id', $this->enrollment->id)->firstOrFail();
        $this->assertSame('submitted', $sub->status);
        $this->assertNotNull($sub->submitted_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'homework.submission.student_submit']);
    }

    public function test_graded_homework_cannot_be_resubmitted(): void
    {
        HomeworkSubmission::create([
            'homework_id' => $this->homework->id,
            'enrollment_id' => $this->enrollment->id,
            'status' => 'graded', 'marks' => 15, 'submitted_at' => now(),
        ]);

        $this->actingAs($this->studentUser)
            ->post('/student/homework/'.$this->homework->id.'/submit')
            ->assertStatus(422);
    }

    public function test_teacher_can_view_and_grade_homework(): void
    {
        HomeworkSubmission::create([
            'homework_id' => $this->homework->id,
            'enrollment_id' => $this->enrollment->id,
            'status' => 'submitted', 'submitted_at' => now(),
        ]);

        $this->actingAs($this->teacher)->get('/teacher/homework/'.$this->homework->id)
            ->assertOk()->assertSee('Ch 4 exercises');

        $this->actingAs($this->teacher)->post('/teacher/homework/'.$this->homework->id.'/grade', [
            'entries' => [
                $this->enrollment->id => ['marks' => 18, 'status' => 'graded'],
                'bogus-id' => ['marks' => 5, 'status' => 'graded'],
            ],
        ])->assertRedirect();

        $sub = HomeworkSubmission::where('homework_id', $this->homework->id)
            ->where('enrollment_id', $this->enrollment->id)->firstOrFail();
        $this->assertSame('graded', $sub->status);
        $this->assertSame('18.00', $sub->marks);
        $this->assertSame(1, HomeworkSubmission::count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'homework.submissions.grade']);
    }

    public function test_teacher_of_other_subject_cannot_access_homework(): void
    {
        $otherSubject = Subject::create(['code' => 'CHEM', 'name_en' => 'Chemistry', 'status' => 'active']);
        $this->homework->update(['subject_id' => $otherSubject->id]);

        $this->actingAs($this->teacher)->get('/teacher/homework/'.$this->homework->id)
            ->assertForbidden();
        $this->actingAs($this->teacher)->post('/teacher/homework/'.$this->homework->id.'/grade', [
            'entries' => [$this->enrollment->id => ['marks' => 10, 'status' => 'graded']],
        ])->assertForbidden();
    }

    public function test_student_without_matching_enrollment_gets_404(): void
    {
        $other = User::factory()->create(['status' => 'active']);
        $this->actingAs($other)
            ->post('/student/homework/'.$this->homework->id.'/submit')
            ->assertNotFound();
    }

    public function test_admin_can_view_and_grade_homework_submissions(): void
    {
        HomeworkSubmission::create([
            'homework_id' => $this->homework->id,
            'enrollment_id' => $this->enrollment->id,
            'status' => 'submitted', 'submitted_at' => now(),
        ]);

        $admin = $this->userWithPermissions(['teaching.view', 'teaching.manage']);

        $this->actingAs($admin)->get('/admin/homework/'.$this->homework->id)
            ->assertOk()->assertSee('Ch 4 exercises');

        $sub = HomeworkSubmission::where('homework_id', $this->homework->id)->firstOrFail();
        $this->actingAs($admin)->post('/admin/homework/'.$this->homework->id.'/submissions/'.$sub->id.'/grade', [
            'marks' => 20, 'status' => 'graded',
        ])->assertRedirect();

        $this->assertSame('graded', $sub->fresh()->status);
        $this->assertSame('20.00', $sub->fresh()->marks);
    }

    private function userWithPermissions(array $keys): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => 'test_'.uniqid(),
            'name' => 'Test Role', 'is_system' => false,
        ]);
        foreach ($keys as $key) {
            $permission = Permission::firstOrCreate(
                ['key' => $key],
                ['module' => explode('.', $key)[0], 'description' => $key],
            );
            $role->permissions()->attach($permission->id);
        }
        $campus = Campus::where('code', 'A')->firstOrFail();
        $user = User::factory()->create([
            'institution_id' => $campus->institution_id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'campus_id' => $campus->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }
}
