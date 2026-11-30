<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\EmployeeClearance;
use App\Models\EmployeeContract;
use App\Models\EmployeeDocument;
use App\Models\EmployeeLeaveBalance;
use App\Models\EmployeeSalaryAssignment;
use App\Models\LeaveType;
use App\Models\SalaryStructure;
use App\Services\CampusScopeService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EmployeeHrController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function storeContract(Request $request, Employee $employee): RedirectResponse
    {
        $this->assertEmployeeAccess($employee);
        $data = $request->validate([
            'contract_type' => ['required', Rule::in(['permanent', 'contract', 'part_time', 'probation'])],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'salary_structure_id' => ['nullable', 'string', 'exists:salary_structures,id'],
            'status' => ['required', Rule::in(['active', 'expired', 'terminated'])],
        ]);

        $contract = EmployeeContract::create($data + ['employee_id' => $employee->id]);
        Audit::record('employee_contract.create', $contract, null, $contract->only(['contract_type', 'starts_on']), $employee->campus_id);

        return redirect()->route('admin.employees.show', $employee)->with('status', 'Contract added.');
    }

    public function storeSalaryAssignment(Request $request, Employee $employee): RedirectResponse
    {
        $this->assertEmployeeAccess($employee);
        $data = $request->validate([
            'structure_id' => ['required', 'string', 'exists:salary_structures,id'],
            'base' => ['required', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ]);

        // Structure must be global or match the employee's campus.
        $structure = SalaryStructure::findOrFail($data['structure_id']);
        abort_if($structure->campus_id && $structure->campus_id !== $employee->campus_id, 422, 'Structure belongs to a different campus.');

        $assignment = EmployeeSalaryAssignment::create([
            'employee_id' => $employee->id,
            'structure_id' => $data['structure_id'],
            'base_poisha' => Money::toPoisha($data['base']),
            'effective_from' => $data['effective_from'],
            'effective_to' => $data['effective_to'] ?? null,
        ]);

        Audit::record('employee_salary_assignment.create', $assignment, null, null, $employee->campus_id);

        return redirect()->route('admin.employees.show', $employee)->with('status', 'Salary assignment added.');
    }

    public function destroySalaryAssignment(EmployeeSalaryAssignment $assignment): RedirectResponse
    {
        $employee = $assignment->employee;
        $this->assertEmployeeAccess($employee);
        Audit::record('employee_salary_assignment.delete', $assignment, null, null, $employee->campus_id);
        $assignment->delete();

        return redirect()->route('admin.employees.show', $employee)->with('status', 'Assignment removed.');
    }

    public function storeDocument(Request $request, Employee $employee): RedirectResponse
    {
        $this->assertEmployeeAccess($employee);
        $data = $request->validate([
            'doc_type' => ['required', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:160'],
            'expires_on' => ['nullable', 'date'],
        ]);

        $document = EmployeeDocument::create($data + ['employee_id' => $employee->id]);
        Audit::record('employee_document.create', $document, null, null, $employee->campus_id);

        return redirect()->route('admin.employees.show', $employee)->with('status', 'Document recorded.');
    }

    public function storeClearance(Request $request, Employee $employee): RedirectResponse
    {
        $this->assertEmployeeAccess($employee);
        $data = $request->validate(['item' => ['required', 'string', 'max:80'], 'note' => ['nullable', 'string', 'max:500']]);

        $clearance = EmployeeClearance::create($data + ['employee_id' => $employee->id]);
        Audit::record('employee_clearance.create', $clearance, null, null, $employee->campus_id);

        return redirect()->route('admin.employees.show', $employee)->with('status', 'Clearance item added.');
    }

    public function decideClearance(Request $request, EmployeeClearance $clearance): RedirectResponse
    {
        $employee = $clearance->employee;
        $this->assertEmployeeAccess($employee);
        $data = $request->validate([
            'status' => ['required', Rule::in(['cleared', 'blocked'])],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        abort_unless($clearance->status === 'pending', 422, 'Clearance already decided.');

        $clearance->update([
            'status' => $data['status'],
            'note' => $data['note'] ?? $clearance->note,
            'cleared_by' => $data['status'] === 'cleared' ? $request->user()->id : null,
        ]);

        Audit::record('employee_clearance.'.$data['status'], $clearance, ['status' => 'pending'], ['status' => $data['status']], $employee->campus_id);

        return redirect()->route('admin.employees.show', $employee)->with('status', 'Clearance updated.');
    }

    public function storeLeaveBalance(Request $request, Employee $employee): RedirectResponse
    {
        $this->assertEmployeeAccess($employee);
        $data = $request->validate([
            'leave_type_id' => ['required', 'string', 'exists:leave_types,id'],
            'entitled_days' => ['required', 'numeric', 'min:0'],
            'carried_over' => ['nullable', 'numeric', 'min:0'],
            'academic_year_id' => ['nullable', 'string', 'exists:academic_years,id'],
        ]);

        EmployeeLeaveBalance::updateOrCreate(
            [
                'employee_id' => $employee->id,
                'leave_type_id' => $data['leave_type_id'],
                'academic_year_id' => $data['academic_year_id'] ?? null,
            ],
            [
                'entitled_days' => $data['entitled_days'],
                'carried_over' => $data['carried_over'] ?? 0,
            ]
        );

        Audit::record('employee_leave_balance.upsert', $employee, null, null, $employee->campus_id);

        return redirect()->route('admin.employees.show', $employee)->with('status', 'Leave balance saved.');
    }

    private function assertEmployeeAccess(Employee $employee): void
    {
        $user = request()->user();
        abort_unless(
            $this->scope->canAccess($user, $employee->campus_id)
                && \App\Models\Campus::whereKey($employee->campus_id)->where('institution_id', $user->institution_id)->exists(),
            403
        );
    }
}
