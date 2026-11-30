<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LeaveApplicationRequest;
use App\Models\Campus;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveApproval;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaveApplicationController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        $applications = $this->visibleQuery($user, $campusIds)
            ->with(['leaveType', 'employee.campus', 'applicant.profile', 'approvals'])
            ->when(request('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('from_date')
            ->paginate(25)
            ->withQueryString();

        return view('admin.leave-applications.index', [
            'applications' => $applications,
            'canApprove' => $user->hasPermission('leave.approve'),
        ]);
    }

    public function create(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        return view('admin.leave-applications.form', [
            'application' => null,
            'leaveTypes' => $this->typeOptions($campusIds),
            'employees' => Employee::whereIn('campus_id', $campusIds)->where('status', 'active')
                ->with('user.profile')->orderBy('employee_no')->get(['id', 'campus_id', 'employee_no', 'user_id']),
            'users' => User::where('institution_id', request()->user()->institution_id)
                ->where('status', 'active')->with('profile')->orderBy('email')->limit(500)->get(['id', 'email', 'phone']),
        ]);
    }

    public function store(LeaveApplicationRequest $request): RedirectResponse
    {
        $this->assertEmployeeCampus($request->input('employee_id'));

        $application = LeaveApplication::create($request->validated() + ['status' => 'pending']);

        Audit::record('leave.apply', $application, null, $application->only(['employee_id', 'leave_type_id', 'from_date', 'to_date', 'status']), $application->employee?->campus_id);

        return redirect()->route('admin.leave-applications.index')->with('status', 'Leave application submitted.');
    }

    public function show(LeaveApplication $leaveApplication): View
    {
        $this->assertVisible($leaveApplication);
        $leaveApplication->load(['leaveType', 'employee.campus', 'employee.user.profile', 'applicant.profile', 'approvals.approver']);

        return view('admin.leave-applications.show', [
            'application' => $leaveApplication,
            'canApprove' => request()->user()->hasPermission('leave.approve'),
        ]);
    }

    public function decide(Request $request, LeaveApplication $leaveApplication): RedirectResponse
    {
        $this->assertVisible($leaveApplication);
        abort_unless($leaveApplication->status === 'pending', 403);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($leaveApplication, $data) {
            LeaveApproval::create([
                'application_id' => $leaveApplication->id,
                'approver_user_id' => request()->user()->id,
                'decision' => $data['decision'],
                'note' => $data['note'] ?? null,
            ]);
            $leaveApplication->update(['status' => $data['decision'] === 'approved' ? 'approved' : 'rejected']);
        });

        Audit::record('leave.'.$data['decision'], $leaveApplication, ['status' => 'pending'], ['status' => $leaveApplication->status], $leaveApplication->employee?->campus_id);

        return redirect()->route('admin.leave-applications.show', $leaveApplication)->with('status', 'Leave application '.$data['decision'].'.');
    }

    private function visibleQuery($user, $campusIds)
    {
        return LeaveApplication::query()
            ->where(function ($q) use ($campusIds, $user) {
                $q->whereHas('employee', fn ($e) => $e->whereIn('campus_id', $campusIds))
                    ->orWhere('applicant_user_id', $user->id);
            });
    }

    private function assertVisible(LeaveApplication $application): void
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');
        $visible = $application->employee?->campus_id
            ? $this->scope->canAccess($user, $application->employee->campus_id)
            : $application->applicant_user_id === $user->id;
        abort_unless($visible, 403);
    }

    private function assertEmployeeCampus(?string $employeeId): void
    {
        if (! $employeeId) {
            return;
        }
        $employee = Employee::find($employeeId);
        abort_unless($employee && $this->scope->canAccess(request()->user(), $employee->campus_id), 403);
    }

    private function typeOptions($campusIds)
    {
        return LeaveType::where(fn ($q) => $q->whereNull('campus_id')->orWhereIn('campus_id', $campusIds))
            ->orderBy('code')->get(['id', 'code', 'name_en']);
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
    }
}
