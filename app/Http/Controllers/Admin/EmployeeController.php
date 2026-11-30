<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EmployeeRequest;
use App\Models\AcademicYear;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        $employees = Employee::whereIn('campus_id', $campusIds)
            ->with(['user.profile', 'campus', 'department', 'designation'])
            ->when(request('q'), fn ($q, $s) => $q->where('employee_no', 'like', "%{$s}%"))
            ->orderBy('employee_no')
            ->paginate(20)
            ->withQueryString();

        return view('admin.employees.index', compact('employees'));
    }

    public function create(): View
    {
        return view('admin.employees.form', [
            'employee' => null,
            'campuses' => $this->campusOptions(),
            'departments' => $this->departmentOptions(),
            'designations' => Designation::where('status', 'active')->orderBy('code')->get(),
            'users' => $this->userOptions(),
        ]);
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        $this->assertCampusAllowed($request->input('campus_id'));

        $employee = Employee::create($request->validated());

        Audit::record('employee.create', $employee, null, $employee->only(['campus_id', 'employee_no', 'status']), $employee->campus_id);

        return redirect()->route('admin.employees.index')->with('status', 'Employee created.');
    }

    public function show(Employee $employee): View
    {
        $this->authorizeEmployee($employee);
        $employee->load([
            'user.profile', 'campus', 'department', 'designation',
            'assignments.subject', 'assignments.class', 'assignments.academicYear',
            'contracts.salaryStructure', 'salaryAssignments.structure.components',
            'documents', 'clearances.clearedBy', 'leaveBalances.leaveType',
        ]);

        return view('admin.employees.show', [
            'employee' => $employee,
            'salaryStructures' => SalaryStructure::where(fn ($q) => $q->whereNull('campus_id')->orWhere('campus_id', $employee->campus_id))
                ->where('status', 'active')->orderBy('code')->get(['id', 'code', 'name_en', 'campus_id']),
            'leaveTypes' => LeaveType::where(fn ($q) => $q->whereNull('campus_id')->orWhere('campus_id', $employee->campus_id))
                ->where('status', 'active')->get(['id', 'name_en', 'campus_id']),
            'academicYears' => AcademicYear::where('institution_id', $employee->user?->institution_id ?? request()->user()->institution_id)
                ->orderByDesc('starts_on')->get(['id', 'name']),
        ]);
    }

    public function edit(Employee $employee): View
    {
        $this->authorizeEmployee($employee);

        return view('admin.employees.form', [
            'employee' => $employee,
            'campuses' => $this->campusOptions(),
            'departments' => $this->departmentOptions(),
            'designations' => Designation::where('status', 'active')->orWhere('id', $employee->designation_id)->orderBy('code')->get(),
            'users' => $this->userOptions($employee->user_id),
        ]);
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $this->authorizeEmployee($employee);
        $this->assertCampusAllowed($request->input('campus_id'));

        $employee->update($request->validated());

        Audit::record('employee.update', $employee, null, $employee->only(['campus_id', 'employee_no', 'status']), $employee->campus_id);

        return redirect()->route('admin.employees.index')->with('status', 'Employee updated.');
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
    }

    private function campusOptions()
    {
        return $this->scopedCampuses(request()->user())->orderBy('code')->get(['id', 'code', 'name_en']);
    }

    private function departmentOptions()
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        return Department::whereIn('campus_id', $campusIds)->orderBy('code')->get(['id', 'campus_id', 'code', 'name_en']);
    }

    private function userOptions(?string $currentId = null)
    {
        $user = request()->user();

        return User::where('institution_id', $user->institution_id)
            ->where('status', 'active')
            ->when($currentId, fn ($q) => $q->orWhere('id', $currentId))
            ->with('profile')
            ->orderBy('email')
            ->limit(500)
            ->get(['id', 'email', 'phone']);
    }

    private function authorizeEmployee(Employee $employee): void
    {
        $this->assertCampusAllowed($employee->campus_id);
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
