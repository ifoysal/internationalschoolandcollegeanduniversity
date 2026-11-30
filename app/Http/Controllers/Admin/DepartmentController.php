<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DepartmentRequest;
use App\Models\Campus;
use App\Models\Department;
use App\Models\Faculty;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        $departments = Department::whereIn('campus_id', $campusIds)
            ->with(['campus', 'faculty'])
            ->orderBy('code')
            ->paginate(20);

        return view('admin.departments.index', compact('departments'));
    }

    public function create(): View
    {
        return view('admin.departments.form', [
            'department' => null,
            'campuses' => $this->campusOptions(),
            'faculties' => collect(),
        ]);
    }

    public function store(DepartmentRequest $request): RedirectResponse
    {
        $this->assertCampusAllowed($request->input('campus_id'));
        $this->assertFacultyInCampus($request->input('faculty_id'), $request->input('campus_id'));

        $department = Department::create($request->validated());

        Audit::record('department.create', $department, null, $department->only(['campus_id', 'faculty_id', 'code', 'name_en']), $department->campus_id);

        return redirect()->route('admin.departments.index')->with('status', 'Department created.');
    }

    public function edit(Department $department): View
    {
        $this->assertCampusAllowed($department->campus_id);

        return view('admin.departments.form', [
            'department' => $department,
            'campuses' => $this->campusOptions(),
            'faculties' => $this->facultiesFor($department->campus_id),
        ]);
    }

    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->assertCampusAllowed($department->campus_id);
        $this->assertCampusAllowed($request->input('campus_id'));
        $this->assertFacultyInCampus($request->input('faculty_id'), $request->input('campus_id'));

        $department->update($request->validated());

        Audit::record('department.update', $department, null, $department->only(['campus_id', 'faculty_id', 'code', 'name_en', 'name_bn']), $department->campus_id);

        return redirect()->route('admin.departments.index')->with('status', 'Department updated.');
    }

    private function scopedCampuses($user)
    {
        return $this->scope->applyTo(Campus::query(), $user, $user->institution_id);
    }

    private function campusOptions()
    {
        return $this->scopedCampuses(request()->user())->orderBy('code')->get(['id', 'code', 'name_en']);
    }

    private function facultiesFor(string $campusId)
    {
        return Faculty::where('campus_id', $campusId)->orderBy('code')->get(['id', 'code', 'name_en']);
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

    private function assertFacultyInCampus(?string $facultyId, string $campusId): void
    {
        if ($facultyId === null || $facultyId === '') {
            return;
        }
        abort_unless(Faculty::whereKey($facultyId)->where('campus_id', $campusId)->exists(), 422);
    }
}
