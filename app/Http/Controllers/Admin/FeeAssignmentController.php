<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campus;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\StudentEnrollment;
use App\Models\StudentFeeAdjustment;
use App\Models\StudentFeeAssignment;
use App\Services\CampusScopeService;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeeAssignmentController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampusIds(request()->user());

        $assignments = StudentFeeAssignment::whereHas('enrollment', fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->with(['enrollment.student.profile', 'enrollment.campus', 'structure'])
            ->when(request('structure_id'), fn ($q, $v) => $q->where('structure_id', $v))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        $adjustments = StudentFeeAdjustment::whereHas('enrollment', fn ($q) => $q->whereIn('campus_id', $campusIds))
            ->with(['enrollment.student.profile', 'feeType', 'approver'])
            ->latest()->limit(15)->get();

        return view('admin.fee-assignments.index', [
            'assignments' => $assignments,
            'adjustments' => $adjustments,
            'structures' => FeeStructure::whereIn('campus_id', $campusIds)->where('status', '!=', 'closed')->orderBy('name')->get(['id', 'name', 'campus_id']),
            'enrollments' => StudentEnrollment::whereIn('campus_id', $campusIds)->where('status', 'active')
                ->with('student.profile', 'campus')->orderByDesc('started_on')->limit(200)->get(),
            'feeTypes' => FeeType::where('status', 'active')->orderBy('code')->get(['id', 'code', 'name_en']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'string'],
            'structure_id' => ['required', 'string'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
        ]);

        $enrollment = StudentEnrollment::findOrFail($data['enrollment_id']);
        $structure = FeeStructure::findOrFail($data['structure_id']);

        $this->assertCampusAllowed($enrollment->campus_id);
        abort_unless($structure->campus_id === $enrollment->campus_id, 422, 'Structure belongs to a different campus.');
        abort_unless($structure->status === 'active', 422, 'Fee structure is not active.');

        $assignment = StudentFeeAssignment::create($data);
        Audit::record('student_fee_assignment.create', $assignment, null, $assignment->only(['enrollment_id', 'structure_id', 'effective_from']), $enrollment->campus_id);

        return redirect()->route('admin.fee-assignments.index')->with('status', 'Fee structure assigned.');
    }

    public function destroy(StudentFeeAssignment $studentFeeAssignment): RedirectResponse
    {
        $this->assertCampusAllowed($studentFeeAssignment->enrollment?->campus_id);

        Audit::record('student_fee_assignment.delete', $studentFeeAssignment, $studentFeeAssignment->only(['enrollment_id', 'structure_id']), null, $studentFeeAssignment->enrollment?->campus_id);
        $studentFeeAssignment->delete();

        return redirect()->route('admin.fee-assignments.index')->with('status', 'Assignment removed.');
    }

    public function storeAdjustment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enrollment_id' => ['required', 'string'],
            'fee_type_id' => ['nullable', 'string', 'exists:fee_types,id'],
            'type' => ['required', Rule::in(['discount', 'waiver', 'surcharge'])],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $enrollment = StudentEnrollment::findOrFail($data['enrollment_id']);
        $this->assertCampusAllowed($enrollment->campus_id);

        $adjustment = StudentFeeAdjustment::create([
            'enrollment_id' => $enrollment->id,
            'fee_type_id' => $data['fee_type_id'] ?: null,
            'type' => $data['type'],
            'amount_poisha' => Money::toPoisha($data['amount']),
            'reason' => $data['reason'] ?? null,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        Audit::record('student_fee_adjustment.create', $adjustment, null, $adjustment->only(['enrollment_id', 'type', 'amount_poisha']), $enrollment->campus_id);

        return redirect()->route('admin.fee-assignments.index')->with('status', 'Adjustment recorded.');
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

    private function scopedCampusIds($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id)->pluck('id');
    }
}
