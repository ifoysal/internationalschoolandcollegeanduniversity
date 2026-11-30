<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LeaveTypeRequest;
use App\Models\Campus;
use App\Models\LeaveType;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LeaveTypeController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        $types = LeaveType::where(fn ($q) => $q->whereNull('campus_id')->orWhereIn('campus_id', $campusIds))
            ->with('campus')->orderBy('code')->paginate(30);

        return view('admin.leave-types.index', compact('types'));
    }

    public function create(): View
    {
        return view('admin.leave-types.form', [
            'type' => null,
            'campuses' => $this->campusOptions(),
        ]);
    }

    public function store(LeaveTypeRequest $request): RedirectResponse
    {
        if ($request->filled('campus_id')) {
            $this->assertCampusAllowed($request->input('campus_id'));
        }

        $data = $request->validated();
        $data['is_paid'] = $request->boolean('is_paid');
        $type = LeaveType::create($data);

        Audit::record('leave_type.create', $type, null, $type->only(['campus_id', 'code', 'name_en']), $type->campus_id);

        return redirect()->route('admin.leave-types.index')->with('status', 'Leave type created.');
    }

    public function edit(LeaveType $leaveType): View
    {
        $this->assertTypeCampus($leaveType);

        return view('admin.leave-types.form', [
            'type' => $leaveType,
            'campuses' => $this->campusOptions(),
        ]);
    }

    public function update(LeaveTypeRequest $request, LeaveType $leaveType): RedirectResponse
    {
        $this->assertTypeCampus($leaveType);
        if ($request->filled('campus_id')) {
            $this->assertCampusAllowed($request->input('campus_id'));
        }

        $data = $request->validated();
        $data['is_paid'] = $request->boolean('is_paid');
        $leaveType->update($data);

        Audit::record('leave_type.update', $leaveType, null, $leaveType->only(['campus_id', 'code', 'name_en']), $leaveType->campus_id);

        return redirect()->route('admin.leave-types.index')->with('status', 'Leave type updated.');
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
    }

    private function campusOptions()
    {
        return $this->scopedCampuses(request()->user())->orderBy('code')->get(['id', 'code', 'name_en']);
    }

    private function assertTypeCampus(LeaveType $type): void
    {
        if ($type->campus_id) {
            $this->assertCampusAllowed($type->campus_id);
        }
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
