<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AttendanceSession;
use App\Models\Campus;
use App\Models\EducationLevel;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\ExamCandidate;
use App\Models\ExamType;
use App\Models\ExaminationSession;
use App\Models\Guardian;
use App\Models\Institution;
use App\Models\Program;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentEnrollment;
use App\Models\StudentExamResult;
use App\Models\StudentGuardian;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SelfServiceTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Inst', 'status' => 'active']);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'A',
            'name_en' => 'Campus A', 'type' => 'mixed', 'status' => 'active',
        ]);
    }

    private function makeUser(string $roleKey): User
    {
        $role = Role::firstOrCreate(
            ['institution_id' => null, 'key' => $roleKey],
            ['name' => ucfirst($roleKey), 'is_system' => true],
        );
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'status' => 'active',
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function enrollmentFixture(): array
    {
        $year = AcademicYear::firstOrCreate(
            ['institution_id' => $this->institution->id, 'name' => '2026'],
            ['starts_on' => '2026-01-01', 'ends_on' => '2026-12-31', 'status' => 'open'],
        );
        $level = EducationLevel::firstOrCreate(
            ['code' => 'sec'],
            ['name_en' => 'Secondary', 'category' => 'secondary'],
        );
        $program = Program::firstOrCreate(
            ['campus_id' => $this->campus->id, 'code' => 'HSC'],
            ['education_level_id' => $level->id, 'name_en' => 'HSC', 'status' => 'active'],
        );
        $class = SchoolClass::firstOrCreate(
            ['campus_id' => $this->campus->id, 'program_id' => $program->id, 'name_en' => 'Class 11'],
            ['education_level_id' => $level->id, 'sequence' => 1],
        );
        $section = Section::firstOrCreate(
            ['class_id' => $class->id, 'academic_year_id' => $year->id, 'name' => 'A'],
            [],
        );

        return [$year, $program, $class, $section];
    }

    private function makeStudent(User $user, array $fixture): Student
    {
        [$year, $program, $class, $section] = $fixture;
        $student = Student::create([
            'institution_id' => $this->institution->id,
            'user_id' => $user->id, 'student_no' => 'STU-'.uniqid(), 'status' => 'active',
        ]);
        StudentEnrollment::create([
            'student_id' => $student->id, 'campus_id' => $this->campus->id,
            'academic_year_id' => $year->id, 'program_id' => $program->id,
            'class_id' => $class->id, 'section_id' => $section->id,
            'status' => 'active', 'started_on' => '2026-01-10',
        ]);

        return $student;
    }

    public function test_student_sees_own_enrollment_attendance_and_results(): void
    {
        $user = $this->makeUser('student');
        $fixture = $this->enrollmentFixture();
        [$year, $program, $class, $section] = $fixture;
        $student = $this->makeStudent($user, $fixture);
        $enrollment = $student->enrollments()->first();

        $session = AttendanceSession::create([
            'campus_id' => $this->campus->id, 'section_id' => $section->id,
            'session_date' => '2026-02-01', 'status' => 'closed',
        ]);
        StudentAttendance::create([
            'session_id' => $session->id, 'enrollment_id' => $enrollment->id, 'status' => 'present',
        ]);

        $term = \App\Models\AcademicTerm::create([
            'academic_year_id' => $year->id, 'name' => 'Final Term',
            'kind' => 'term', 'starts_on' => '2026-09-01', 'ends_on' => '2026-12-15', 'sequence' => 1,
        ]);
        $examSession = ExaminationSession::create([
            'campus_id' => $this->campus->id, 'academic_year_id' => $year->id,
            'term_id' => $term->id, 'name' => 'Annual 2026', 'status' => 'published',
        ]);
        $type = ExamType::create(['code' => 'final', 'name_en' => 'Final']);
        $exam = Exam::create([
            'session_id' => $examSession->id, 'exam_type_id' => $type->id,
            'name' => 'Final Exam', 'status' => 'published',
        ]);
        $candidate = ExamCandidate::create(['exam_id' => $exam->id, 'enrollment_id' => $enrollment->id]);
        StudentExamResult::create([
            'candidate_id' => $candidate->id, 'total_marks' => 550, 'gpa' => 3.50, 'result_status' => 'pass',
        ]);

        $response = $this->actingAs($user)->get(route('self.dashboard'));
        $response->assertOk();
        $response->assertSee($student->student_no);
        $response->assertSee('Final Exam');
        $response->assertSee('3.50');

        $data = $response->viewData('data');
        $this->assertCount(1, $data['students']);
        $this->assertSame(100.0, $data['students'][0]['attendance_pct']);
    }

    public function test_parent_sees_verified_children_only(): void
    {
        $parent = $this->makeUser('parent');
        $guardian = Guardian::create([
            'user_id' => $parent->id, 'name' => 'Guardian', 'phone' => '01700000000',
        ]);
        $fixture = $this->enrollmentFixture();

        $child = $this->makeStudent($this->makeUser('student'), $fixture);
        StudentGuardian::create([
            'student_id' => $child->id, 'guardian_id' => $guardian->id,
            'relation' => 'father', 'is_primary' => true, 'verified_at' => now(),
        ]);

        // Unverified link must not appear.
        $other = $this->makeStudent($this->makeUser('student'), $fixture);
        StudentGuardian::create([
            'student_id' => $other->id, 'guardian_id' => $guardian->id,
            'relation' => 'uncle', 'verified_at' => null,
        ]);

        $response = $this->actingAs($parent)->get(route('self.dashboard'));
        $response->assertOk();

        $children = $response->viewData('data')['children'];
        $this->assertCount(1, $children);
        $this->assertSame($child->id, $children[0]['student']->id);
    }

    public function test_teacher_sees_employee_profile_and_assignments(): void
    {
        $user = $this->makeUser('teacher');
        $fixture = $this->enrollmentFixture();
        [$year, $program, $class, $section] = $fixture;

        $employee = Employee::create([
            'user_id' => $user->id, 'campus_id' => $this->campus->id,
            'employee_no' => 'EMP-1', 'status' => 'active', 'joined_on' => '2024-01-01',
        ]);
        $subject = \App\Models\Subject::create(['code' => 'PHY', 'name_en' => 'Physics', 'is_credit_based' => false]);
        TeacherAssignment::create([
            'employee_id' => $employee->id, 'campus_id' => $this->campus->id,
            'academic_year_id' => $year->id, 'class_id' => $class->id,
            'section_id' => $section->id, 'subject_id' => $subject->id,
            'role' => 'subject_teacher', 'status' => 'active',
        ]);

        $response = $this->actingAs($user)->get(route('self.dashboard'));
        $response->assertOk();
        $response->assertSee('Physics');
        $response->assertSee('EMP-1') ;

        $this->assertNotNull($response->viewData('data')['employee']);
    }

    public function test_employee_can_apply_for_leave_from_self_portal(): void
    {
        $user = $this->makeUser('teacher');
        $role = $user->roles()->first();
        $permission = \App\Models\Permission::firstOrCreate(
            ['key' => 'leave.apply'], ['module' => 'hr', 'description' => 'leave.apply'],
        );
        $role->permissions()->attach($permission->id);
        $user->flushAuthzCache();

        Employee::create([
            'user_id' => $user->id, 'campus_id' => $this->campus->id,
            'employee_no' => 'EMP-L1', 'status' => 'active',
        ]);
        $type = \App\Models\LeaveType::create([
            'campus_id' => null, 'code' => 'CL', 'name_en' => 'Casual Leave',
            'is_paid' => true, 'max_days' => 10,
        ]);

        $response = $this->actingAs($user)->post(route('self.leave.store'), [
            'leave_type_id' => $type->id,
            'from_date' => '2026-03-01',
            'to_date' => '2026-03-03',
            'reason' => 'Family function',
        ]);

        $response->assertRedirect(route('self.dashboard'));
        $this->assertDatabaseHas('leave_applications', [
            'applicant_user_id' => $user->id,
            'leave_type_id' => $type->id,
            'status' => 'pending',
        ]);
    }

    public function test_leave_apply_requires_permission_and_employee_record(): void
    {
        // No employee record → 404 even with permission.
        $user = $this->makeUser('teacher');
        $role = $user->roles()->first();
        $permission = \App\Models\Permission::firstOrCreate(
            ['key' => 'leave.apply'], ['module' => 'hr', 'description' => 'leave.apply'],
        );
        $role->permissions()->attach($permission->id);
        $user->flushAuthzCache();
        $type = \App\Models\LeaveType::create([
            'campus_id' => null, 'code' => 'CL', 'name_en' => 'Casual', 'is_paid' => true,
        ]);

        $this->actingAs($user)->post(route('self.leave.store'), [
            'leave_type_id' => $type->id,
            'from_date' => '2026-03-01',
            'to_date' => '2026-03-02',
        ])->assertNotFound();

        // Employee exists but no permission → 403.
        Employee::create([
            'user_id' => $user->id, 'campus_id' => $this->campus->id,
            'employee_no' => 'EMP-L2', 'status' => 'active',
        ]);
        $plain = $this->makeUser('staff');
        Employee::create([
            'user_id' => $plain->id, 'campus_id' => $this->campus->id,
            'employee_no' => 'EMP-L3', 'status' => 'active',
        ]);

        $this->actingAs($plain)->post(route('self.leave.store'), [
            'leave_type_id' => $type->id,
            'from_date' => '2026-03-01',
            'to_date' => '2026-03-02',
        ])->assertForbidden();
    }

    public function test_result_card_requires_publication_and_ownership(): void
    {
        $user = $this->makeUser('student');
        $fixture = $this->enrollmentFixture();
        [$year] = $fixture;
        $student = $this->makeStudent($user, $fixture);
        $enrollment = $student->enrollments()->first();

        $term = \App\Models\AcademicTerm::create([
            'academic_year_id' => $year->id, 'name' => 'Final', 'kind' => 'term', 'sequence' => 1,
        ]);
        $examSession = ExaminationSession::create([
            'campus_id' => $this->campus->id, 'academic_year_id' => $year->id,
            'term_id' => $term->id, 'name' => 'Annual', 'status' => 'closed',
        ]);
        $type = ExamType::create(['code' => 'mid', 'name_en' => 'Midterm']);
        $exam = Exam::create([
            'session_id' => $examSession->id, 'exam_type_id' => $type->id,
            'name' => 'Midterm Exam', 'status' => 'published',
        ]);
        $subject = \App\Models\Subject::create(['code' => 'BAN', 'name_en' => 'Bangla', 'is_credit_based' => false]);
        $examSubject = \App\Models\ExamSubject::create(['exam_id' => $exam->id, 'subject_id' => $subject->id]);
        $candidate = ExamCandidate::create(['exam_id' => $exam->id, 'enrollment_id' => $enrollment->id]);
        \App\Models\StudentSubjectResult::create([
            'candidate_id' => $candidate->id, 'exam_subject_id' => $examSubject->id,
            'total_marks' => 80, 'letter' => 'A', 'grade_point' => 5.00, 'is_pass' => true,
        ]);
        StudentExamResult::create([
            'candidate_id' => $candidate->id, 'total_marks' => 80, 'gpa' => 5.00, 'result_status' => 'pass',
        ]);

        // Unpublished → 404.
        $this->actingAs($user)->get(route('self.results.show', $candidate))->assertNotFound();

        // Publish → visible.
        \App\Models\ResultPublication::create([
            'exam_id' => $exam->id, 'published_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('self.results.show', $candidate));
        $response->assertOk();
        $response->assertSee('Midterm Exam');
        $response->assertSee('Bangla');
        $response->assertSee('5.00');

        // Another student's candidate → 404.
        $otherUser = $this->makeUser('student');
        $otherStudent = $this->makeStudent($otherUser, $this->enrollmentFixture());
        $otherCandidate = ExamCandidate::create([
            'exam_id' => $exam->id,
            'enrollment_id' => $otherStudent->enrollments()->first()->id,
        ]);
        $this->actingAs($user)->get(route('self.results.show', $otherCandidate))->assertNotFound();
    }

    public function test_student_sees_coursework_for_enrolled_section(): void
    {
        $user = $this->makeUser('student');
        $fixture = $this->enrollmentFixture();
        [, , , $section] = $fixture;
        $student = $this->makeStudent($user, $fixture);
        $enrollment = $student->enrollments()->first();
        $subject = \App\Models\Subject::create(['code' => 'ENG', 'name_en' => 'English', 'is_credit_based' => false]);

        \App\Models\Homework::create([
            'section_id' => $section->id, 'subject_id' => $subject->id,
            'title' => 'Read chapter 4', 'due_on' => '2026-03-01',
        ]);

        $published = \App\Models\Assignment::create([
            'campus_id' => $this->campus->id, 'section_id' => $section->id,
            'subject_id' => $subject->id, 'title' => 'Essay one',
            'status' => 'published', 'max_marks' => 20, 'due_on' => '2026-03-10',
        ]);
        \App\Models\Assignment::create([
            'campus_id' => $this->campus->id, 'section_id' => $section->id,
            'subject_id' => $subject->id, 'title' => 'Hidden draft',
            'status' => 'draft',
        ]);
        \App\Models\AssignmentSubmission::create([
            'assignment_id' => $published->id, 'enrollment_id' => $enrollment->id,
            'marks' => 18, 'status' => 'graded',
        ]);

        $response = $this->actingAs($user)->get(route('self.dashboard'));
        $response->assertOk();
        $response->assertSee('Read chapter 4');
        $response->assertSee('Essay one');
        $response->assertSee('18');
        $response->assertDontSee('Hidden draft');
    }

    public function test_student_sees_invoices_and_verified_payments(): void
    {
        $user = $this->makeUser('student');
        $fixture = $this->enrollmentFixture();
        $student = $this->makeStudent($user, $fixture);

        $invoice = \App\Models\Invoice::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $this->campus->id,
            'invoice_no' => 'INV-001', 'student_id' => $student->id,
            'status' => 'partial', 'issue_date' => '2026-02-01', 'due_date' => '2026-03-01',
            'total_poisha' => 120000, 'paid_poisha' => 50000, 'balance_poisha' => 70000,
        ]);
        \App\Models\Invoice::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $this->campus->id,
            'invoice_no' => 'INV-DRAFT', 'student_id' => $student->id,
            'status' => 'draft', 'total_poisha' => 99900,
        ]);
        \App\Models\InvoiceItem::create([
            'invoice_id' => $invoice->id, 'description' => 'Tuition fee',
            'qty' => 1, 'unit_poisha' => 120000, 'total_poisha' => 120000,
        ]);
        $payment = \App\Models\Payment::create([
            'campus_id' => $this->campus->id, 'institution_id' => $this->institution->id,
            'receipt_no' => 'RCP-1', 'amount_poisha' => 50000, 'status' => 'verified',
            'received_at' => now(),
        ]);
        \App\Models\Payment::create([
            'campus_id' => $this->campus->id, 'institution_id' => $this->institution->id,
            'receipt_no' => 'RCP-PENDING', 'amount_poisha' => 10000, 'status' => 'pending',
        ]);
        \App\Models\PaymentAllocation::create([
            'payment_id' => $payment->id, 'invoice_id' => $invoice->id, 'amount_poisha' => 50000,
        ]);
        $pendingPayment = \App\Models\Payment::where('receipt_no', 'RCP-PENDING')->first();
        \App\Models\PaymentAllocation::create([
            'payment_id' => $pendingPayment->id, 'invoice_id' => $invoice->id, 'amount_poisha' => 10000,
        ]);

        $response = $this->actingAs($user)->get(route('self.dashboard'));
        $response->assertOk();
        $response->assertSee('INV-001');
        $response->assertSee('Tuition fee');
        $response->assertSee('RCP-1');
        $response->assertSee('৳1,200.00');
        $response->assertDontSee('INV-DRAFT');
        $response->assertDontSee('RCP-PENDING');
    }

    public function test_employee_sees_approved_payslips(): void
    {
        $user = $this->makeUser('staff');
        $employee = Employee::create([
            'user_id' => $user->id, 'campus_id' => $this->campus->id,
            'employee_no' => 'EMP-P1', 'status' => 'active',
        ]);

        $period = \App\Models\PayrollPeriod::create([
            'institution_id' => $this->institution->id, 'name' => 'March 2026',
            'kind' => 'monthly', 'starts_on' => '2026-03-01', 'ends_on' => '2026-03-31',
            'status' => 'closed',
        ]);
        $run = \App\Models\PayrollRun::create([
            'period_id' => $period->id, 'campus_id' => $this->campus->id,
            'status' => 'approved',
        ]);
        $item = \App\Models\PayrollItem::create([
            'run_id' => $run->id, 'employee_id' => $employee->id,
            'gross_poisha' => 5000000, 'deduction_poisha' => 500000, 'net_poisha' => 4500000,
            'status' => 'paid',
        ]);
        // A 'calculated' (unapproved) item for another employee must stay hidden.
        $other = Employee::create([
            'user_id' => $this->makeUser('staff')->id, 'campus_id' => $this->campus->id,
            'employee_no' => 'EMP-P2', 'status' => 'active',
        ]);
        \App\Models\PayrollItem::create([
            'run_id' => $run->id, 'employee_id' => $other->id,
            'gross_poisha' => 100, 'deduction_poisha' => 0, 'net_poisha' => 100,
            'status' => 'calculated',
        ]);
        $structure = \App\Models\SalaryStructure::create([
            'campus_id' => $this->campus->id, 'code' => 'STD', 'name_en' => 'Standard',
        ]);
        $component = \App\Models\SalaryComponent::create([
            'structure_id' => $structure->id, 'code' => 'BASIC', 'name_en' => 'Basic',
            'type' => 'earning', 'calc_method' => 'fixed', 'amount_poisha' => 5000000,
        ]);
        \App\Models\PayrollItemComponent::create([
            'payroll_item_id' => $item->id, 'component_id' => $component->id,
            'component_type' => 'earning', 'amount_poisha' => 5000000,
        ]);
        \App\Models\SalaryPayment::create([
            'payroll_item_id' => $item->id, 'paid_on' => '2026-04-05', 'reference' => 'BNK-1',
        ]);

        $response = $this->actingAs($user)->get(route('self.dashboard'));
        $response->assertOk();
        $response->assertSee('March 2026');
        $response->assertSee('৳45,000.00');
        $response->assertSee('Basic');
        $response->assertSee('2026-04-05');
        $response->assertDontSee('৳1.00');
    }

    public function test_student_and_staff_see_library_circulation(): void
    {
        $user = $this->makeUser('student');
        $fixture = $this->enrollmentFixture();
        $student = $this->makeStudent($user, $fixture);

        $branch = \App\Models\LibraryBranch::create([
            'institution_id' => $this->institution->id, 'code' => 'MAIN',
            'name_en' => 'Main Library', 'is_main' => true, 'status' => 'active',
        ]);
        $book = \App\Models\Book::create([
            'institution_id' => $this->institution->id, 'title_en' => 'Physics Vol. 1',
        ]);
        $copy = \App\Models\BookCopy::create([
            'institution_id' => $this->institution->id, 'book_id' => $book->id,
            'library_branch_id' => $branch->id, 'accession_no' => 'ACC-1',
        ]);

        $membership = \App\Models\LibraryMembership::create([
            'institution_id' => $this->institution->id, 'library_branch_id' => $branch->id,
            'member_type' => 'student', 'student_id' => $student->id,
            'membership_no' => 'LM-1', 'status' => 'active',
        ]);
        \App\Models\BookIssue::create([
            'institution_id' => $this->institution->id, 'book_copy_id' => $copy->id,
            'library_membership_id' => $membership->id,
            'issued_at' => now()->subDays(10), 'due_at' => now()->subDay(), 'status' => 'issued',
        ]);
        \App\Models\BookReservation::create([
            'institution_id' => $this->institution->id, 'book_id' => $book->id,
            'library_membership_id' => $membership->id, 'requested_at' => now(), 'status' => 'pending',
        ]);
        \App\Models\LibraryFine::create([
            'institution_id' => $this->institution->id, 'library_membership_id' => $membership->id,
            'fine_type' => 'overdue', 'amount_poisha' => 5000, 'status' => 'pending',
        ]);

        $response = $this->actingAs($user)->get(route('self.dashboard'));
        $response->assertOk();
        $response->assertSee('Physics Vol. 1');
        $response->assertSee('Overdue');
        $response->assertSee('৳50.00');

        // Staff membership via user_id also surfaces on /me.
        $staff = $this->makeUser('staff');
        $staffMembership = \App\Models\LibraryMembership::create([
            'institution_id' => $this->institution->id, 'library_branch_id' => $branch->id,
            'member_type' => 'staff', 'user_id' => $staff->id,
            'membership_no' => 'LM-2', 'status' => 'active',
        ]);
        \App\Models\BookIssue::create([
            'institution_id' => $this->institution->id, 'book_copy_id' => $copy->id,
            'library_membership_id' => $staffMembership->id,
            'issued_at' => now(), 'due_at' => now()->addDays(14), 'status' => 'issued',
        ]);

        $this->actingAs($staff)->get(route('self.dashboard'))
            ->assertOk()
            ->assertSee('Physics Vol. 1');
    }

    public function test_student_and_employee_document_download_scoped(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Storage::disk('local')->put('docs/cert.pdf', 'pdf-bytes');

        $file = \App\Models\FileUpload::create([
            'uploader_id' => null, 'disk' => 'local', 'path' => 'docs/cert.pdf',
            'original_name' => 'cert.pdf', 'mime_type' => 'application/pdf',
            'size_bytes' => 9, 'visibility' => 'private',
        ]);

        // Student document visible to owner, hidden from others.
        $user = $this->makeUser('student');
        $fixture = $this->enrollmentFixture();
        $student = $this->makeStudent($user, $fixture);
        $doc = \App\Models\StudentDocument::create([
            'student_id' => $student->id, 'type' => 'certificate',
            'file_id' => $file->id, 'verified_at' => now(),
        ]);

        $this->actingAs($user)->get(route('self.dashboard'))
            ->assertOk()->assertSee('cert.pdf');

        $this->actingAs($user)->get(route('self.documents.student.download', $doc))
            ->assertOk();

        $other = $this->makeUser('student');
        $this->makeStudent($other, $this->enrollmentFixture());
        $this->actingAs($other)->get(route('self.documents.student.download', $doc))
            ->assertNotFound();

        // Employee document: only the owning employee.
        $staffUser = $this->makeUser('staff');
        $employee = Employee::create([
            'user_id' => $staffUser->id, 'campus_id' => $this->campus->id,
            'employee_no' => 'EMP-DOC', 'status' => 'active', 'joined_on' => '2024-01-01',
        ]);
        $empDoc = \App\Models\EmployeeDocument::create([
            'employee_id' => $employee->id, 'doc_type' => 'nid', 'title' => 'NID Card',
            'file_id' => $file->id,
        ]);

        $this->actingAs($staffUser)->get(route('self.dashboard'))
            ->assertOk()->assertSee('NID Card');
        $this->actingAs($staffUser)->get(route('self.documents.employee.download', $empDoc))
            ->assertOk();
        $this->actingAs($user)->get(route('self.documents.employee.download', $empDoc))
            ->assertNotFound();
    }

    public function test_student_sees_active_transport_allocation(): void
    {
        $user = $this->makeUser('student');
        $fixture = $this->enrollmentFixture();
        $student = $this->makeStudent($user, $fixture);

        $route = \App\Models\TransportRoute::create([
            'institution_id' => $this->institution->id, 'campus_id' => $this->campus->id,
            'code' => 'RT-1', 'name_en' => 'Mirpur Route', 'direction' => 'one_way',
            'status' => 'active',
        ]);
        $stop = \App\Models\TransportStop::create([
            'institution_id' => $this->institution->id, 'name_en' => 'Section 10',
        ]);
        \App\Models\StudentTransportAllocation::create([
            'institution_id' => $this->institution->id, 'student_id' => $student->id,
            'transport_route_id' => $route->id, 'transport_stop_id' => $stop->id,
            'allocated_on' => '2026-01-01', 'status' => 'active',
        ]);
        \App\Models\StudentTransportAllocation::create([
            'institution_id' => $this->institution->id, 'student_id' => $student->id,
            'transport_route_id' => $route->id, 'transport_stop_id' => $stop->id,
            'allocated_on' => '2025-01-01', 'ends_on' => '2025-12-31', 'status' => 'ended',
        ]);

        $this->actingAs($user)->get(route('self.dashboard'))
            ->assertOk()
            ->assertSee('Mirpur Route')
            ->assertSee('Section 10');
    }

    public function test_student_sees_active_hostel_allocation(): void
    {
        $user = $this->makeUser('student');
        $fixture = $this->enrollmentFixture();
        $student = $this->makeStudent($user, $fixture);

        $hostel = \App\Models\Hostel::create([
            'institution_id' => $this->institution->id, 'campus_id' => $this->campus->id,
            'code' => 'H-1', 'name_en' => 'Ashoka Hall', 'type' => 'boys', 'status' => 'active',
        ]);
        $building = \App\Models\HostelBuilding::create([
            'hostel_id' => $hostel->id, 'code' => 'BA', 'name_en' => 'Block A', 'floors' => 3, 'status' => 'active',
        ]);
        $room = \App\Models\HostelRoom::create([
            'hostel_building_id' => $building->id, 'room_no' => '101',
            'type' => 'double', 'capacity' => 2, 'status' => 'active',
        ]);
        $bed = \App\Models\HostelBed::create([
            'hostel_room_id' => $room->id, 'bed_no' => 'A', 'status' => 'active',
        ]);
        \App\Models\HostelAllocation::create([
            'institution_id' => $this->institution->id, 'student_id' => $student->id,
            'hostel_bed_id' => $bed->id, 'allocated_on' => '2026-01-01',
            'monthly_fee_poisha' => 250000, 'status' => 'active',
        ]);
        $vacantBed = \App\Models\HostelBed::create([
            'hostel_room_id' => $room->id, 'bed_no' => 'B', 'status' => 'active',
        ]);
        \App\Models\HostelAllocation::create([
            'institution_id' => $this->institution->id, 'student_id' => $student->id,
            'hostel_bed_id' => $vacantBed->id, 'allocated_on' => '2025-01-01',
            'ends_on' => '2025-12-31', 'status' => 'vacated',
        ]);

        $response = $this->actingAs($user)->get(route('self.dashboard'));
        $response->assertOk()
            ->assertSee('Ashoka Hall')
            ->assertSee('101')
            ->assertSee('৳2,500.00');
    }

    public function test_user_without_links_sees_empty_state(): void
    {
        $user = $this->makeUser('student');

        $response = $this->actingAs($user)->get(route('self.dashboard'));
        $response->assertOk();
        $response->assertSee(__('portal.self.empty'));
    }

    public function test_student_role_dashboard_redirects_to_student_portal(): void
    {
        $user = $this->makeUser('student');

        $this->actingAs($user)->get('/dashboard')
            ->assertRedirect(route('student.dashboard'));
    }

    public function test_user_sees_targeted_notices_and_can_mark_read(): void
    {
        $user = $this->makeUser('student');

        $notice = \App\Models\Notice::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $this->campus->id,
            'title' => 'Exam schedule released',
            'body' => 'Final exams start next week.',
            'audience' => 'students',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        \App\Models\NoticeRecipient::create([
            'notice_id' => $notice->id, 'user_id' => $user->id,
        ]);

        // Unpublished / future notice must not leak even with a recipient row.
        $draft = \App\Models\Notice::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $this->campus->id,
            'title' => 'Secret draft',
            'body' => 'Not yet public.',
            'audience' => 'students',
            'status' => 'draft',
        ]);
        \App\Models\NoticeRecipient::create([
            'notice_id' => $draft->id, 'user_id' => $user->id,
        ]);

        // A notice for someone else stays hidden.
        $other = \App\Models\Notice::create([
            'institution_id' => $this->institution->id,
            'campus_id' => $this->campus->id,
            'title' => 'Staff only memo',
            'body' => 'Internal note.',
            'audience' => 'staff',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        \App\Models\NoticeRecipient::create([
            'notice_id' => $other->id, 'user_id' => $this->makeUser('staff')->id,
        ]);

        $response = $this->actingAs($user)->get(route('self.dashboard'));
        $response->assertOk();
        $response->assertSee('Exam schedule released');
        $response->assertDontSee('Secret draft');
        $response->assertDontSee('Staff only memo');

        $notices = $response->viewData('data')['notices'];
        $this->assertCount(1, $notices);
        $this->assertNull($notices[0]->read_at);

        $this->actingAs($user)->post(route('self.notices.read'))
            ->assertRedirect(route('self.dashboard'));

        $this->assertNotNull(
            \App\Models\NoticeRecipient::where('notice_id', $notice->id)
                ->where('user_id', $user->id)->value('read_at')
        );
    }
}
