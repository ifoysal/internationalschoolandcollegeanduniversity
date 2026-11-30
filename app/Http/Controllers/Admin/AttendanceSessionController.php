<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AttendanceSessionRequest;
use App\Models\AttendanceSession;
use App\Models\Campus;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\StudentAttendance;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Services\CampusScopeService;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceSessionController extends Controller
{
    public const STATUSES = ['present', 'absent', 'late', 'excused'];

    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        $sessions = AttendanceSession::whereIn('campus_id', $campusIds)
            ->with(['campus', 'section.class', 'subject', 'employee.user.profile'])
            ->when(request('section_id'), fn ($q, $v) => $q->where('section_id', $v))
            ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('session_date')
            ->paginate(25)
            ->withQueryString();

        return view('admin.attendance.index', [
            'sessions' => $sessions,
            'sections' => $this->sectionOptions($campusIds),
        ]);
    }

    public function create(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        return view('admin.attendance.form', [
            'session' => null,
            'campuses' => $this->campusOptions(),
            'sections' => $this->sectionOptions($campusIds),
            'subjects' => Subject::orderBy('code')->get(['id', 'code', 'name_en']),
            'employees' => Employee::whereIn('campus_id', $campusIds)->where('status', 'active')
                ->with('user.profile')->orderBy('employee_no')->get(['id', 'campus_id', 'employee_no', 'user_id']),
        ]);
    }

    public function store(AttendanceSessionRequest $request): RedirectResponse
    {
        $this->assertCampusAllowed($request->input('campus_id'));

        $session = AttendanceSession::create($request->safe()->only([
            'campus_id', 'section_id', 'subject_id', 'session_date', 'employee_id',
        ]) + ['status' => 'open']);

        Audit::record('attendance_session.create', $session, null, $session->only(['campus_id', 'section_id', 'session_date']), $session->campus_id);

        return redirect()->route('admin.attendance.show', $session)->with('status', 'Attendance session created.');
    }

    public function show(AttendanceSession $attendanceSession): View
    {
        $this->assertCampusAllowed($attendanceSession->campus_id);

        $attendanceSession->load(['campus', 'section.class', 'subject', 'records.enrollment.student.profile']);

        $enrollments = StudentEnrollment::where('section_id', $attendanceSession->section_id)
            ->where('status', 'active')
            ->with('student.profile')
            ->orderBy('roll_no')
            ->get();

        $records = $attendanceSession->records->keyBy('enrollment_id');

        return view('admin.attendance.show', [
            'session' => $attendanceSession,
            'enrollments' => $enrollments,
            'records' => $records,
            'statuses' => self::STATUSES,
            'editable' => $attendanceSession->status === 'open' && request()->user()->hasPermission('attendance.manage'),
            'canRequestCorrection' => request()->user()->hasPermission('attendance.correct'),
        ]);
    }

    public function update(Request $request, AttendanceSession $attendanceSession): RedirectResponse
    {
        $this->assertCampusAllowed($attendanceSession->campus_id);
        abort_unless($attendanceSession->status === 'open', 403);

        $data = $request->validate([
            'marks' => ['required', 'array'],
            'marks.*' => ['required', Rule::in(self::STATUSES)],
        ]);

        $validEnrollmentIds = StudentEnrollment::where('section_id', $attendanceSession->section_id)
            ->whereIn('id', array_keys($data['marks']))->pluck('id')->all();

        DB::transaction(function () use ($attendanceSession, $data, $validEnrollmentIds) {
            foreach ($data['marks'] as $enrollmentId => $status) {
                if (! in_array($enrollmentId, $validEnrollmentIds, true)) {
                    continue;
                }
                StudentAttendance::updateOrCreate(
                    ['session_id' => $attendanceSession->id, 'enrollment_id' => $enrollmentId],
                    ['status' => $status]
                );
            }
        });

        Audit::record('attendance_session.update', $attendanceSession, null, ['marked' => count($data['marks'])], $attendanceSession->campus_id);

        return redirect()->route('admin.attendance.show', $attendanceSession)->with('status', 'Attendance saved.');
    }

    public function close(AttendanceSession $attendanceSession): RedirectResponse
    {
        $this->assertCampusAllowed($attendanceSession->campus_id);
        abort_unless($attendanceSession->status === 'open', 403);

        $institutionId = Campus::whereKey($attendanceSession->campus_id)->value('institution_id');

        $autoAbsent = Settings::bool('attendance_auto_mark_absent', false, $institutionId);
        $markedAbsent = 0;

        DB::transaction(function () use ($attendanceSession, $autoAbsent, &$markedAbsent) {
            $attendanceSession->update(['status' => 'closed']);

            if ($autoAbsent) {
                $existing = StudentAttendance::where('session_id', $attendanceSession->id)
                    ->pluck('enrollment_id')->all();

                $missing = StudentEnrollment::where('section_id', $attendanceSession->section_id)
                    ->where('status', 'active')
                    ->when($existing !== [], fn ($q) => $q->whereNotIn('id', $existing))
                    ->pluck('id');

                foreach ($missing as $enrollmentId) {
                    StudentAttendance::create([
                        'session_id' => $attendanceSession->id,
                        'enrollment_id' => $enrollmentId,
                        'status' => 'absent',
                    ]);
                    $markedAbsent++;
                }
            }
        });

        Audit::record('attendance_session.close', $attendanceSession, ['status' => 'open'], ['status' => 'closed', 'auto_absent' => $markedAbsent], $attendanceSession->campus_id);

        $message = 'Attendance session closed.';
        if ($markedAbsent > 0) {
            $message .= ' '.$markedAbsent.' unmarked student(s) recorded absent.';
        }

        return redirect()->route('admin.attendance.index')->with('status', $message);
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
    }

    private function campusOptions()
    {
        return $this->scopedCampuses(request()->user())->orderBy('code')->get(['id', 'code', 'name_en']);
    }

    private function sectionOptions($campusIds)
    {
        return Section::whereIn('class_id', SchoolClass::whereIn('campus_id', $campusIds)->select('id'))
            ->with('class:id,campus_id,name_en')
            ->orderBy('name')->get(['id', 'class_id', 'academic_year_id', 'name']);
    }

    private function assertCampusAllowed(string $campusId): void
    {
        $user = request()->user();
        abort_unless(
            $this->scope->canAccess($user, $campusId)
                && Campus::whereKey($campusId)->where('institution_id', $user->institution_id)->exists(),
            403
        );
    }
}
