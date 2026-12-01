<?php

namespace App\Http\Controllers\TeacherPortal;

use App\Http\Controllers\Controller;
use App\Models\AttendanceSession;
use App\Models\Campus;
use App\Models\Employee;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\StudentAttendance;
use App\Models\StudentEnrollment;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Teacher classroom workflows — my teaching assignments, class rosters
 * and student attendance marking. Scope is the teacher's own employee
 * record: a session is only reachable when its section+subject pair is
 * covered by an active teacher_assignments row for that employee.
 */
class ClassroomController extends Controller
{
    public const STATUSES = ['present', 'absent', 'late', 'excused'];

    public const SUBMISSION_STATUSES = ['submitted', 'graded', 'returned'];

    /** Active teaching assignments for the user's employee record. */
    private function assignments(User $user)
    {
        $employee = $this->employee($user);
        if (! $employee) {
            return collect();
        }

        return TeacherAssignment::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'active')
            ->with(['class', 'section', 'subject', 'academicYear', 'campus'])
            ->orderBy('academic_year_id')
            ->get();
    }

    private function employee(User $user): ?Employee
    {
        return Employee::query()->where('user_id', $user->id)->first();
    }

    public function classes(Request $request): View
    {
        $assignments = $this->assignments($request->user());

        $counts = StudentEnrollment::query()
            ->whereIn('section_id', $assignments->pluck('section_id')->filter()->all())
            ->where('status', 'active')
            ->selectRaw('section_id, count(*) as total')
            ->groupBy('section_id')
            ->pluck('total', 'section_id');

        return view('teacher.classes.index', [
            'assignments' => $assignments,
            'counts' => $counts,
        ]);
    }

    public function classShow(Request $request, TeacherAssignment $assignment): View
    {
        abort_unless($assignment->employee_id === $this->employee($request->user())?->id, 404);
        $assignment->load(['class', 'section', 'subject', 'academicYear', 'campus']);

        $enrollments = $assignment->section_id
            ? StudentEnrollment::where('section_id', $assignment->section_id)
                ->where('status', 'active')
                ->with('student.profile')
                ->orderBy('roll_no')
                ->get()
            : collect();

        $sessions = AttendanceSession::query()
            ->where('section_id', $assignment->section_id)
            ->when($assignment->subject_id, fn ($q) => $q->where('subject_id', $assignment->subject_id))
            ->latest('session_date')
            ->limit(10)
            ->get();

        $homework = Homework::query()
            ->where('section_id', $assignment->section_id)
            ->when($assignment->subject_id, fn ($q) => $q->where('subject_id', $assignment->subject_id))
            ->latest()
            ->limit(10)
            ->get();

        return view('teacher.classes.show', [
            'assignment' => $assignment,
            'enrollments' => $enrollments,
            'sessions' => $sessions,
            'homework' => $homework,
        ]);
    }

    public function attendance(Request $request): View
    {
        $assignments = $this->assignments($request->user());

        // Only sessions whose (section, subject) pair is covered by one of
        // the teacher's active assignments — mirrors assertCanAccess().
        $sessions = AttendanceSession::query()
            ->where(function ($q) use ($assignments) {
                foreach ($assignments as $a) {
                    if (! $a->section_id) {
                        continue;
                    }
                    $q->orWhere(fn ($s) => $s->where('section_id', $a->section_id)
                        ->when(
                            $a->subject_id,
                            fn ($s2) => $s2->where('subject_id', $a->subject_id),
                            fn ($s2) => $s2->whereNull('subject_id'),
                        ));
                }
            })
            ->with(['section.class', 'subject'])
            ->latest('session_date')
            ->paginate(20);

        return view('teacher.attendance.index', [
            'assignments' => $assignments,
            'sessions' => $sessions,
        ]);
    }

    public function storeAttendance(Request $request): RedirectResponse
    {
        $assignments = $this->assignments($request->user());

        $data = $request->validate([
            'teacher_assignment_id' => ['required', 'string'],
            'session_date' => ['required', 'date'],
            'period_id' => ['nullable', 'string'],
        ]);

        $assignment = $assignments->firstWhere('id', $data['teacher_assignment_id']);
        abort_unless($assignment?->section_id, 404);

        $session = AttendanceSession::create([
            'campus_id' => $assignment->campus_id,
            'section_id' => $assignment->section_id,
            'subject_id' => $assignment->subject_id,
            'period_id' => $data['period_id'] ?? null,
            'employee_id' => $this->employee($request->user())->id,
            'session_date' => $data['session_date'],
            'status' => 'open',
        ]);

        Audit::record('attendance_session.create', $session, null, null, $session->campus_id);

        return redirect()->route('teacher.attendance.show', $session)
            ->with('status', __('portal.teacher.attendance_created'));
    }

    public function showAttendance(Request $request, AttendanceSession $session): View
    {
        $this->assertCanAccess($request->user(), $session);
        $session->load(['campus', 'section.class', 'subject', 'records.enrollment.student.profile']);

        $enrollments = StudentEnrollment::where('section_id', $session->section_id)
            ->where('status', 'active')
            ->with('student.profile')
            ->orderBy('roll_no')
            ->get();

        return view('teacher.attendance.show', [
            'session' => $session,
            'enrollments' => $enrollments,
            'records' => $session->records->keyBy('enrollment_id'),
            'statuses' => self::STATUSES,
        ]);
    }

    public function updateAttendance(Request $request, AttendanceSession $session): RedirectResponse
    {
        $this->assertCanAccess($request->user(), $session);
        abort_unless($session->status === 'open', 403);

        $data = $request->validate([
            'marks' => ['required', 'array'],
            'marks.*' => ['required', Rule::in(self::STATUSES)],
        ]);

        $validIds = StudentEnrollment::where('section_id', $session->section_id)
            ->whereIn('id', array_keys($data['marks']))->pluck('id')->all();

        DB::transaction(function () use ($session, $data, $validIds) {
            foreach ($data['marks'] as $enrollmentId => $status) {
                if (! in_array($enrollmentId, $validIds, true)) {
                    continue;
                }
                StudentAttendance::updateOrCreate(
                    ['session_id' => $session->id, 'enrollment_id' => $enrollmentId],
                    ['status' => $status]
                );
            }
        });

        Audit::record('attendance_session.update', $session, null, ['marked' => count($data['marks'])], $session->campus_id);

        return redirect()->route('teacher.attendance.show', $session)
            ->with('status', __('portal.teacher.attendance_saved'));
    }

    public function closeAttendance(Request $request, AttendanceSession $session): RedirectResponse
    {
        $this->assertCanAccess($request->user(), $session);
        abort_unless($session->status === 'open', 403);

        $institutionId = Campus::whereKey($session->campus_id)->value('institution_id');
        $autoAbsent = Settings::bool('attendance_auto_mark_absent', false, $institutionId);
        $markedAbsent = 0;

        DB::transaction(function () use ($session, $autoAbsent, &$markedAbsent) {
            $session->update(['status' => 'closed']);

            if ($autoAbsent) {
                $existing = StudentAttendance::where('session_id', $session->id)
                    ->pluck('enrollment_id')->all();

                $missing = StudentEnrollment::where('section_id', $session->section_id)
                    ->where('status', 'active')
                    ->when($existing !== [], fn ($q) => $q->whereNotIn('id', $existing))
                    ->pluck('id');

                foreach ($missing as $enrollmentId) {
                    StudentAttendance::create([
                        'session_id' => $session->id,
                        'enrollment_id' => $enrollmentId,
                        'status' => 'absent',
                    ]);
                    $markedAbsent++;
                }
            }
        });

        Audit::record('attendance_session.close', $session, ['status' => 'open'], ['status' => 'closed', 'auto_absent' => $markedAbsent], $session->campus_id);

        return redirect()->route('teacher.attendance.index')
            ->with('status', __('portal.teacher.attendance_closed', ['count' => $markedAbsent]));
    }

    /** Homework submissions for one homework item — teacher-scoped roster. */
    public function homeworkShow(Request $request, Homework $homework): View
    {
        $this->assertCanAccessHomework($request->user(), $homework);
        $homework->load(['section.class', 'subject']);

        $enrollments = StudentEnrollment::where('section_id', $homework->section_id)
            ->where('status', 'active')
            ->with('student.profile')
            ->orderBy('roll_no')
            ->get();

        $submissions = HomeworkSubmission::where('homework_id', $homework->id)
            ->get()
            ->keyBy('enrollment_id');

        return view('teacher.homework.show', [
            'homework' => $homework,
            'enrollments' => $enrollments,
            'submissions' => $submissions,
            'statuses' => self::SUBMISSION_STATUSES,
        ]);
    }

    /** Batch grade/mark homework submissions for the section roster. */
    public function gradeHomework(Request $request, Homework $homework): RedirectResponse
    {
        $this->assertCanAccessHomework($request->user(), $homework);

        $data = $request->validate([
            'entries' => ['required', 'array'],
            'entries.*.marks' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'entries.*.status' => ['required', Rule::in(self::SUBMISSION_STATUSES)],
        ]);

        $validIds = StudentEnrollment::where('section_id', $homework->section_id)
            ->whereIn('id', array_keys($data['entries']))->pluck('id')->all();

        DB::transaction(function () use ($homework, $data, $validIds) {
            foreach ($data['entries'] as $enrollmentId => $entry) {
                if (! in_array($enrollmentId, $validIds, true)) {
                    continue;
                }
                HomeworkSubmission::updateOrCreate(
                    ['homework_id' => $homework->id, 'enrollment_id' => $enrollmentId],
                    [
                        'marks' => $entry['marks'] ?? null,
                        'status' => $entry['status'],
                        'submitted_at' => now(),
                    ]
                );
            }
        });

        $campusId = $homework->section?->class?->campus_id;
        Audit::record('homework.submissions.grade', $homework, null, ['graded' => count($validIds)], $campusId);

        return redirect()->route('teacher.homework.show', $homework)
            ->with('status', __('portal.teacher.homework_graded'));
    }

    /** Teacher may touch a session only if it maps to their assignments. */
    private function assertCanAccess(User $user, AttendanceSession $session): void
    {
        $employee = $this->employee($user);
        abort_unless($employee, 403);

        if ($session->employee_id === $employee->id) {
            return;
        }

        $covered = TeacherAssignment::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'active')
            ->where('section_id', $session->section_id)
            ->where(fn ($q) => $q->whereNull('subject_id')->orWhere('subject_id', $session->subject_id))
            ->exists();

        abort_unless($covered, 403);
    }

    /** Homework is reachable when a section assignment covers its (section, subject) pair. */
    private function assertCanAccessHomework(User $user, Homework $homework): void
    {
        $employee = $this->employee($user);
        abort_unless($employee, 403);

        $covered = TeacherAssignment::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'active')
            ->where('section_id', $homework->section_id)
            ->where(fn ($q) => $q->whereNull('subject_id')->orWhere('subject_id', $homework->subject_id))
            ->exists();

        abort_unless($covered, 403);
    }
}
