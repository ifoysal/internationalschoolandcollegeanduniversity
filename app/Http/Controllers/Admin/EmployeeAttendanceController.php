<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeAttendanceController extends Controller
{
    public const STATUSES = ['present', 'absent', 'leave', 'holiday', 'half_day'];

    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        $records = EmployeeAttendance::whereHas('employee', fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->with(['employee.user.profile', 'employee.campus'])
            ->when(request('employee_id'), fn ($q, $v) => $q->where('employee_id', $v))
            ->when(request('date'), fn ($q, $v) => $q->where('date', $v))
            ->orderByDesc('date')
            ->paginate(30)
            ->withQueryString();

        return view('admin.employee-attendance.index', [
            'records' => $records,
            'employees' => Employee::whereIn('campus_id', $campusIds)->where('status', 'active')
                ->with('user.profile')->orderBy('employee_no')->get(['id', 'employee_no', 'user_id']),
        ]);
    }

    public function upsert(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'string'],
            'date' => ['required', 'date'],
            'in_at' => ['nullable', 'date_format:H:i'],
            'out_at' => ['nullable', 'date_format:H:i'],
            'status' => ['required', \Illuminate\Validation\Rule::in(self::STATUSES)],
        ]);

        $employee = Employee::findOrFail($data['employee_id']);
        $this->assertCampusAllowed($employee->campus_id);

        $record = EmployeeAttendance::where('employee_id', $employee->id)
            ->whereDate('date', $data['date'])
            ->first() ?? new EmployeeAttendance(['employee_id' => $employee->id, 'date' => $data['date']]);

        $record->fill([
            'in_at' => $data['in_at'] ?? null,
            'out_at' => $data['out_at'] ?? null,
            'status' => $data['status'],
        ])->save();

        Audit::record('employee_attendance.upsert', $record, null, $record->only(['employee_id', 'date', 'status']), $employee->campus_id);

        return redirect()->route('admin.employee-attendance.index')->with('status', 'Attendance recorded.');
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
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
