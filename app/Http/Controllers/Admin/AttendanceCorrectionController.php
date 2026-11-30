<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceCorrectionApproval;
use App\Models\Campus;
use App\Models\StudentAttendance;
use App\Services\CampusScopeService;
use App\Support\Audit;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceCorrectionController extends Controller
{
    public const STATUSES = ['present', 'absent', 'late', 'excused'];

    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        $corrections = AttendanceCorrection::whereHas('attendance.session', fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->with(['attendance.session.section.class', 'attendance.enrollment.student.profile', 'requestedBy', 'approvals.approver'])
            ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.attendance-corrections.index', [
            'corrections' => $corrections,
            'canApprove' => request()->user()->hasPermission('attendance.approve'),
        ]);
    }

    public function store(Request $request, StudentAttendance $studentAttendance): RedirectResponse
    {
        $this->assertRecordCampus($studentAttendance);

        $windowDays = Settings::int('attendance_correction_window_days', 0, $studentAttendance->session?->campus?->institution_id);
        if ($windowDays > 0 && $studentAttendance->session?->session_date
            && $studentAttendance->session->session_date->lt(now()->subDays($windowDays))) {
            abort(422, 'Attendance corrections are only allowed within '.$windowDays.' days of the session date.');
        }

        $data = $request->validate([
            'new_status' => ['required', \Illuminate\Validation\Rule::in(self::STATUSES)],
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $correction = AttendanceCorrection::create([
            'attendance_id' => $studentAttendance->id,
            'old_status' => $studentAttendance->status,
            'new_status' => $data['new_status'],
            'reason' => $data['reason'],
            'requested_by' => $request->user()->id,
            'status' => 'pending',
        ]);

        Audit::record('attendance_correction.request', $correction, null, $correction->only(['attendance_id', 'old_status', 'new_status']), $studentAttendance->session?->campus_id);

        return redirect()->back()->with('status', 'Correction requested.');
    }

    public function decide(Request $request, AttendanceCorrection $attendanceCorrection): RedirectResponse
    {
        $this->assertRecordCampus($attendanceCorrection->attendance);
        abort_unless($attendanceCorrection->status === 'pending', 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($attendanceCorrection, $data) {
            AttendanceCorrectionApproval::create([
                'correction_id' => $attendanceCorrection->id,
                'approved_by' => request()->user()->id,
                'decision' => $data['decision'],
                'note' => $data['note'] ?? null,
            ]);

            if ($data['decision'] === 'approved') {
                $attendanceCorrection->attendance->update(['status' => $attendanceCorrection->new_status]);
            }
            $attendanceCorrection->update(['status' => $data['decision'] === 'approved' ? 'approved' : 'rejected']);
        });

        Audit::record('attendance_correction.'.$data['decision'], $attendanceCorrection, ['status' => 'pending'], ['status' => $attendanceCorrection->status], $attendanceCorrection->attendance?->session?->campus_id);

        return redirect()->route('admin.attendance-corrections.index')->with('status', 'Correction '.$data['decision'].'.');
    }

    private function assertRecordCampus(StudentAttendance $record): void
    {
        $campusId = $record->session?->campus_id;
        abort_unless($campusId, 404);
        $user = request()->user();
        abort_unless(
            $this->scope->canAccess($user, $campusId)
                && Campus::whereKey($campusId)->where('institution_id', $user->institution_id)->exists(),
            403
        );
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
    }
}
