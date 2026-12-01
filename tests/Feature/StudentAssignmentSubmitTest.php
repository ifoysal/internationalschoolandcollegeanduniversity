<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Campus;
use App\Models\EducationLevel;
use App\Models\Institution;
use App\Models\Program;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentAssignmentSubmitTest extends TestCase
{
    use RefreshDatabase;

    private User $studentUser;

    private StudentEnrollment $enrollment;

    private Assignment $assignment;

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
        $section = Section::create(['class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A']);
        $subject = Subject::create(['code' => 'PHY', 'name_en' => 'Physics', 'status' => 'active']);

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
            'class_id' => $class->id, 'section_id' => $section->id,
            'status' => 'active', 'started_on' => '2026-01-10',
        ]);
        $this->assignment = Assignment::create([
            'campus_id' => $campus->id, 'section_id' => $section->id,
            'subject_id' => $subject->id, 'title' => 'Essay',
            'status' => 'published', 'due_on' => '2026-03-01',
        ]);
    }

    public function test_student_can_submit_published_assignment(): void
    {
        $this->actingAs($this->studentUser)
            ->post('/student/assignments/'.$this->assignment->id.'/submit')
            ->assertRedirect();

        $sub = AssignmentSubmission::where('assignment_id', $this->assignment->id)
            ->where('enrollment_id', $this->enrollment->id)->firstOrFail();
        $this->assertSame('submitted', $sub->status);
        $this->assertNotNull($sub->submitted_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'assignment.submission.student_submit']);
    }

    public function test_cannot_submit_draft_or_graded_assignment(): void
    {
        $this->assignment->update(['status' => 'draft']);
        $this->actingAs($this->studentUser)
            ->post('/student/assignments/'.$this->assignment->id.'/submit')
            ->assertStatus(422);

        $this->assignment->update(['status' => 'published']);
        AssignmentSubmission::create([
            'assignment_id' => $this->assignment->id,
            'enrollment_id' => $this->enrollment->id,
            'status' => 'graded', 'marks' => 80, 'submitted_at' => now(),
        ]);
        $this->actingAs($this->studentUser)
            ->post('/student/assignments/'.$this->assignment->id.'/submit')
            ->assertStatus(422);
    }

    public function test_student_without_matching_enrollment_gets_404(): void
    {
        $other = User::factory()->create(['status' => 'active']);
        $this->actingAs($other)
            ->post('/student/assignments/'.$this->assignment->id.'/submit')
            ->assertNotFound();
    }

    public function test_resubmit_after_returned_is_allowed(): void
    {
        AssignmentSubmission::create([
            'assignment_id' => $this->assignment->id,
            'enrollment_id' => $this->enrollment->id,
            'status' => 'returned', 'submitted_at' => now()->subDay(),
        ]);

        $this->actingAs($this->studentUser)
            ->post('/student/assignments/'.$this->assignment->id.'/submit')
            ->assertRedirect();

        $this->assertSame('submitted',
            AssignmentSubmission::where('assignment_id', $this->assignment->id)
                ->where('enrollment_id', $this->enrollment->id)->value('status'));
    }
}
