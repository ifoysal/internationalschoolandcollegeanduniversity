<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShiftRequest;
use App\Models\Campus;
use App\Models\Shift;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        $shifts = Shift::whereIn('campus_id', $campusIds)
            ->with('campus')
            ->orderBy('name')
            ->paginate(25);

        return view('admin.shifts.index', compact('shifts'));
    }

    public function create(): View
    {
        return view('admin.shifts.form', [
            'shift' => null,
            'campuses' => $this->campusOptions(),
        ]);
    }

    public function store(ShiftRequest $request): RedirectResponse
    {
        $this->assertCampusAllowed($request->input('campus_id'));

        $shift = Shift::create($request->validated());

        Audit::record('shift.create', $shift, null, $shift->only(['campus_id', 'name', 'starts_at', 'ends_at']), $shift->campus_id);

        return redirect()->route('admin.shifts.index')->with('status', 'Shift created.');
    }

    public function edit(Shift $shift): View
    {
        $this->assertCampusAllowed($shift->campus_id);

        return view('admin.shifts.form', [
            'shift' => $shift,
            'campuses' => $this->campusOptions(),
        ]);
    }

    public function update(ShiftRequest $request, Shift $shift): RedirectResponse
    {
        $this->assertCampusAllowed($shift->campus_id);
        $this->assertCampusAllowed($request->input('campus_id'));

        $shift->update($request->validated());

        Audit::record('shift.update', $shift, null, $shift->only(['campus_id', 'name', 'starts_at', 'ends_at']), $shift->campus_id);

        return redirect()->route('admin.shifts.index')->with('status', 'Shift updated.');
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
    }

    private function campusOptions()
    {
        return $this->scopedCampuses(request()->user())->orderBy('code')->get(['id', 'code', 'name_en']);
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
