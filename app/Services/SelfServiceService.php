<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\BookIssue;
use App\Models\BookReservation;
use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\ExamCandidate;
use App\Models\Guardian;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\HostelAllocation;
use App\Models\Invoice;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use App\Models\LibraryFine;
use App\Models\LibraryMembership;
use App\Models\NoticeRecipient;
use App\Models\PaymentAllocation;
use App\Models\PayrollItem;
use App\Models\ResultPublication;
use App\Models\SemesterResult;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentDocument;
use App\Models\StudentExamResult;
use App\Models\StudentTransportAllocation;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Aggregates self-service portal data for a user across the identity
 * links that exist in the schema: students.user_id, guardians.user_id
 * (via student_guardians), and employees.user_id.
 */
class SelfServiceService
{
    /**
     * @return array{students: Collection<int, array>, children: Collection<int, array>, employee: ?array, leave: Collection<int, LeaveApplication>}
     */
    public function data(User $user): array
    {
        return [
            'students' => $this->ownStudents($user),
            'children' => $this->children($user),
            'employee' => $this->employee($user),
            'library' => $this->libraryForMemberships(
                LibraryMembership::query()
                    ->where('user_id', $user->id)
                    ->where('status', 'active')
                    ->where(fn ($q) => $q->whereNull('expires_on')->orWhere('expires_on', '>=', now()->toDateString()))
                    ->pluck('id')
            ),
            'leave' => LeaveApplication::query()
                ->where('applicant_user_id', $user->id)
                ->with('leaveType:id,name_en')
                ->latest()
                ->limit(8)
                ->get(),
            'notices' => $this->notices($user),
        ];
    }

    /**
     * Published notices addressed to this user, newest first.
     *
     * @return Collection<int, NoticeRecipient>
     */
    public function notices(User $user, int $limit = 8): Collection
    {
        return $this->noticesQuery($user)->limit($limit)->get();
    }

    /** Base query for a user's published notice recipients (join on notices). */
    public function noticesQuery(User $user): Builder
    {
        return NoticeRecipient::query()
            ->join('notices', 'notices.id', '=', 'notice_recipients.notice_id')
            ->where('notice_recipients.user_id', $user->id)
            ->where('notices.status', 'published')
            ->whereNotNull('notices.published_at')
            ->where('notices.published_at', '<=', now())
            ->select('notice_recipients.*')
            ->orderByDesc('notices.published_at')
            ->with('notice.campus:id,name_en,name_bn');
    }

    /**
     * Student ids linked through verified guardian records owned by
     * this user — the parent portal's scope. Does NOT include the
     * user's own student record.
     *
     * @return array<int, string>
     */
    public function guardianStudentIds(User $user): array
    {
        $guardianIds = Guardian::query()->where('user_id', $user->id)->pluck('id');

        if ($guardianIds->isEmpty()) {
            return [];
        }

        return Student::query()
            ->whereHas('guardianLinks', fn ($q) => $q
                ->whereIn('guardian_id', $guardianIds)
                ->whereNotNull('verified_at')
                ->where(fn ($w) => $w->whereNull('ends_on')->orWhere('ends_on', '>=', now()->toDateString())))
            ->pluck('id')
            ->all();
    }

    /**
     * Lightweight per-child summary cards for the parent portal index
     * and dashboard: enrollment, attendance %, outstanding balance.
     *
     * @return Collection<int, array>
     */
    public function childSummaries(User $user): Collection
    {
        $ids = $this->guardianStudentIds($user);

        if ($ids === []) {
            return collect();
        }

        return Student::query()
            ->whereIn('id', $ids)
            ->with(['profile', 'enrollments' => fn ($q) => $q->where('status', 'active')
                ->with(['campus', 'academicYear', 'program', 'class', 'section'])])
            ->get()
            ->map(function (Student $s) {
                $enrollmentIds = $s->enrollments->pluck('id');

                $attended = StudentAttendance::query()
                    ->whereIn('enrollment_id', $enrollmentIds)
                    ->whereIn('status', ['present', 'late'])
                    ->count();
                $totalSessions = StudentAttendance::query()
                    ->whereIn('enrollment_id', $enrollmentIds)
                    ->count();

                $openInvoices = Invoice::query()
                    ->where('student_id', $s->id)
                    ->whereIn('status', ['issued', 'partial'])
                    ->get(['id', 'balance_poisha', 'due_date']);

                return [
                    'student' => $s,
                    'enrollments' => $s->enrollments,
                    'attendance_pct' => $totalSessions > 0 ? round($attended / $totalSessions * 100, 1) : null,
                    'balance_poisha' => (int) $openInvoices->sum('balance_poisha'),
                    'open_invoices' => $openInvoices->count(),
                    'next_due' => $openInvoices->sortBy('due_date')->first()?->due_date,
                ];
            });
    }

    /**
     * Full student card for one guardian-linked child, or null when the
     * student is not a verified child of this user.
     */
    public function childCard(User $user, Student $student): ?array
    {
        if (! in_array($student->id, $this->guardianStudentIds($user), true)) {
            return null;
        }

        $student->load(['profile', 'enrollments' => fn ($q) => $q->where('status', 'active')
            ->with(['campus', 'academicYear', 'program', 'class', 'section'])]);

        return $this->studentCard($student);
    }

    /**
     * Consolidated fees view across all guardian-linked children:
     * invoices (latest first) and verified payment allocations.
     *
     * @return array{invoices: Collection, payments: Collection, totals: array}
     */
    public function feesData(User $user): array
    {
        $ids = $this->guardianStudentIds($user);

        if ($ids === []) {
            return ['invoices' => collect(), 'payments' => collect(), 'totals' => ['billed' => 0, 'paid' => 0, 'balance' => 0]];
        }

        $invoices = Invoice::query()
            ->whereIn('student_id', $ids)
            ->whereIn('status', ['issued', 'partial', 'paid'])
            ->with(['student.profile', 'items.feeType:id,name_en', 'campus:id,name_en,name_bn'])
            ->latest('issue_date')
            ->limit(60)
            ->get();

        $payments = PaymentAllocation::query()
            ->whereIn('invoice_id', $invoices->pluck('id'))
            ->whereHas('payment', fn ($q) => $q->where('status', 'verified'))
            ->with(['payment.method', 'invoice:id,invoice_no,student_id', 'invoice.student.profile'])
            ->latest()
            ->limit(30)
            ->get();

        return [
            'invoices' => $invoices,
            'payments' => $payments,
            'totals' => [
                'billed' => (int) $invoices->sum('total_poisha'),
                'paid' => (int) $invoices->sum('paid_poisha'),
                'balance' => (int) $invoices->sum('balance_poisha'),
            ],
        ];
    }

    /**
     * Student ids this user may view: own record plus verified guardian links.
     *
     * @return array<int, string>
     */
    public function visibleStudentIds(User $user): array
    {
        $own = Student::query()->where('user_id', $user->id)->pluck('id');

        $guardianIds = Guardian::query()->where('user_id', $user->id)->pluck('id');
        $children = $guardianIds->isEmpty() ? collect() : Student::query()
            ->whereHas('guardianLinks', fn ($q) => $q
                ->whereIn('guardian_id', $guardianIds)
                ->whereNotNull('verified_at')
                ->where(fn ($w) => $w->whereNull('ends_on')->orWhere('ends_on', '>=', now()->toDateString())))
            ->pluck('id');

        return $own->merge($children)->unique()->values()->all();
    }

    /** Students whose user account is this user. */
    private function ownStudents(User $user): Collection
    {
        return Student::query()
            ->where('user_id', $user->id)
            ->with(['profile', 'enrollments' => fn ($q) => $q->where('status', 'active')
                ->with(['campus', 'academicYear', 'program', 'class', 'section'])])
            ->get()
            ->map(fn (Student $s) => $this->studentCard($s));
    }

    /** Students linked to guardians owned by this user (parent portal). */
    private function children(User $user): Collection
    {
        $guardianIds = Guardian::query()->where('user_id', $user->id)->pluck('id');

        if ($guardianIds->isEmpty()) {
            return collect();
        }

        return Student::query()
            ->whereHas('guardianLinks', fn ($q) => $q
                ->whereIn('guardian_id', $guardianIds)
                ->whereNotNull('verified_at')
                ->where(fn ($w) => $w->whereNull('ends_on')->orWhere('ends_on', '>=', now()->toDateString())))
            ->with(['profile', 'enrollments' => fn ($q) => $q->where('status', 'active')
                ->with(['campus', 'academicYear', 'program', 'class', 'section'])])
            ->get()
            ->map(fn (Student $s) => $this->studentCard($s));
    }

    private function studentCard(Student $student): array
    {
        $enrollments = $student->enrollments;
        $enrollmentIds = $enrollments->pluck('id');

        $attended = StudentAttendance::query()
            ->whereIn('enrollment_id', $enrollmentIds)
            ->whereIn('status', ['present', 'late'])
            ->count();
        $totalSessions = StudentAttendance::query()
            ->whereIn('enrollment_id', $enrollmentIds)
            ->count();

        $candidateIds = ExamCandidate::query()
            ->whereIn('enrollment_id', $enrollmentIds)
            ->pluck('id');

        $results = StudentExamResult::query()
            ->whereIn('candidate_id', $candidateIds)
            ->with('candidate.exam:id,name')
            ->latest()
            ->limit(5)
            ->get();

        $semesterResults = SemesterResult::query()
            ->whereIn('enrollment_id', $enrollmentIds)
            ->with('term:id,name')
            ->latest()
            ->get()
            ->sortByDesc('created_at')
            ->unique('enrollment_id')
            ->keyBy('enrollment_id');

        $examIds = $results->map(fn ($r) => $r->candidate?->exam_id)->filter()->unique();
        $publishedExamIds = ResultPublication::query()
            ->whereIn('exam_id', $examIds)
            ->whereNotNull('published_at')
            ->pluck('exam_id');

        $sectionIds = $enrollments->pluck('section_id')->filter()->unique();

        $homework = Homework::query()
            ->whereIn('section_id', $sectionIds)
            ->with('subject:id,code,name_en')
            ->orderBy('due_on')
            ->limit(10)
            ->get();

        $assignments = Assignment::query()
            ->whereIn('section_id', $sectionIds)
            ->whereIn('status', ['published', 'closed'])
            ->with('subject:id,code,name_en')
            ->orderBy('due_on')
            ->limit(10)
            ->get();

        $submissions = AssignmentSubmission::query()
            ->whereIn('assignment_id', $assignments->pluck('id'))
            ->whereIn('enrollment_id', $enrollmentIds)
            ->get()
            ->keyBy(fn ($s) => $s->assignment_id.':'.$s->enrollment_id);

        $enrollmentsBySection = $enrollments->keyBy('section_id');
        $assignments->each(function ($a) use ($submissions, $enrollmentsBySection) {
            $enrollment = $enrollmentsBySection->get($a->section_id);
            $a->setRelation('mySubmission', $enrollment
                ? $submissions->get($a->id.':'.$enrollment->id)
                : null);
        });

        $hwSubmissions = HomeworkSubmission::query()
            ->whereIn('homework_id', $homework->pluck('id'))
            ->whereIn('enrollment_id', $enrollmentIds)
            ->get()
            ->keyBy(fn ($s) => $s->homework_id.':'.$s->enrollment_id);
        $homework->each(function ($h) use ($hwSubmissions, $enrollmentsBySection) {
            $enrollment = $enrollmentsBySection->get($h->section_id);
            $h->setRelation('mySubmission', $enrollment
                ? $hwSubmissions->get($h->id.':'.$enrollment->id)
                : null);
        });

        $invoices = Invoice::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ['issued', 'partial', 'paid'])
            ->with(['items.feeType:id,name_en'])
            ->latest('issue_date')
            ->limit(10)
            ->get();

        $payments = PaymentAllocation::query()
            ->whereIn('invoice_id', $invoices->pluck('id'))
            ->whereHas('payment', fn ($q) => $q->where('status', 'verified'))
            ->with(['payment.method', 'invoice:id,invoice_no'])
            ->latest()
            ->limit(8)
            ->get();

        $library = $this->libraryForMemberships(
            LibraryMembership::query()
                ->where('student_id', $student->id)
                ->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('expires_on')->orWhere('expires_on', '>=', now()->toDateString()))
                ->pluck('id')
        );

        $documents = StudentDocument::query()
            ->where('student_id', $student->id)
            ->with('file')
            ->latest()
            ->limit(10)
            ->get();

        $transport = StudentTransportAllocation::query()
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', now()->toDateString()))
            ->with(['route:id,code,name_en,name_bn,direction', 'stop:id,name_en,name_bn', 'vehicle:id,vehicle_no,type'])
            ->latest('allocated_on')
            ->get();

        $hostel = HostelAllocation::query()
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', now()->toDateString()))
            ->with(['bed.room.building.hostel', 'bed.room.building'])
            ->latest('allocated_on')
            ->get();

        $attendancePct = $totalSessions > 0 ? round($attended / $totalSessions * 100, 1) : null;
        $minPercent = Settings::int('academic_attendance_min_percent', 0, $student->institution_id);

        return [
            'student' => $student,
            'enrollments' => $enrollments,
            'semesterResults' => $semesterResults,
            'attendance_pct' => $attendancePct,
            'attendance_below_min' => $attendancePct !== null && $minPercent > 0 && $attendancePct < $minPercent,
            'attendance_total' => $totalSessions,
            'results' => $results,
            'publishedExamIds' => $publishedExamIds,
            'homework' => $homework,
            'assignments' => $assignments,
            'invoices' => $invoices,
            'payments' => $payments,
            'library' => $library,
            'documents' => $documents,
            'transport' => $transport,
            'hostel' => $hostel,
        ];
    }

    /**
     * @param  Collection<int, string>  $membershipIds
     * @return array{issues: Collection, reservations: Collection, fines: Collection}
     */
    private function libraryForMemberships(Collection $membershipIds): array
    {
        if ($membershipIds->isEmpty()) {
            return ['issues' => collect(), 'reservations' => collect(), 'fines' => collect()];
        }

        return [
            'issues' => BookIssue::query()
                ->whereIn('library_membership_id', $membershipIds)
                ->where('status', 'issued')
                ->with('copy.book:id,title_en,title_bn')
                ->latest('issued_at')
                ->limit(10)
                ->get(),
            'reservations' => BookReservation::query()
                ->whereIn('library_membership_id', $membershipIds)
                ->where('status', 'pending')
                ->with('book:id,title_en,title_bn')
                ->latest('requested_at')
                ->limit(10)
                ->get(),
            'fines' => LibraryFine::query()
                ->whereIn('library_membership_id', $membershipIds)
                ->where('status', 'pending')
                ->latest()
                ->limit(10)
                ->get(),
        ];
    }

    private function employee(User $user): ?array
    {
        $employee = Employee::query()
            ->where('user_id', $user->id)
            ->with(['campus', 'department', 'designation'])
            ->first();

        if (! $employee) {
            return null;
        }

        $assignments = TeacherAssignment::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'active')
            ->with(['campus', 'academicYear', 'class', 'section', 'subject'])
            ->latest()
            ->get();

        $leaveTypes = LeaveType::query()
            ->where(fn ($q) => $q->whereNull('campus_id')->orWhere('campus_id', $employee->campus_id))
            ->orderBy('code')
            ->get(['id', 'code', 'name_en']);

        $payslips = PayrollItem::query()
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['approved', 'paid'])
            ->with([
                'run.period:id,name',
                'components.component:id,name_en',
                'salaryPayments.method:id,name_en',
            ])
            ->latest()
            ->limit(12)
            ->get();

        $documents = EmployeeDocument::query()
            ->where('employee_id', $employee->id)
            ->with('file')
            ->latest()
            ->limit(10)
            ->get();

        return ['employee' => $employee, 'assignments' => $assignments, 'leaveTypes' => $leaveTypes, 'payslips' => $payslips, 'documents' => $documents];
    }
}
