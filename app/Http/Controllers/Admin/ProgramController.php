<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProgramRequest;
use App\Models\Campus;
use App\Models\CurriculumVersion;
use App\Models\Department;
use App\Models\EducationLevel;
use App\Models\Program;
use App\Services\CampusScopeService;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function __construct(private CampusScopeService $scope) {}

    public function index(): View
    {
        $campusIds = $this->scopedCampuses(request()->user())->pluck('id');

        $programs = Program::whereIn('campus_id', $campusIds)
            ->with(['campus', 'department', 'educationLevel'])
            ->orderBy('code')
            ->paginate(20);

        return view('admin.programs.index', compact('programs'));
    }

    public function create(): View
    {
        return view('admin.programs.form', $this->formData(null));
    }

    public function store(ProgramRequest $request): RedirectResponse
    {
        $this->assertCampusAllowed($request->input('campus_id'));
        $this->assertDepartmentInCampus($request->input('department_id'), $request->input('campus_id'));

        $program = Program::create($request->validated());

        Audit::record('program.create', $program, null, $program->only(['campus_id', 'department_id', 'code', 'name_en']), $program->campus_id);

        return redirect()->route('admin.programs.index')->with('status', 'Program created.');
    }

    public function edit(Program $program): View
    {
        $this->assertCampusAllowed($program->campus_id);

        return view('admin.programs.form', $this->formData($program));
    }

    public function update(ProgramRequest $request, Program $program): RedirectResponse
    {
        $this->assertCampusAllowed($program->campus_id);
        $this->assertCampusAllowed($request->input('campus_id'));
        $this->assertDepartmentInCampus($request->input('department_id'), $request->input('campus_id'));

        $program->update($request->validated());

        Audit::record('program.update', $program, null, $program->only(['campus_id', 'department_id', 'code', 'name_en', 'status']), $program->campus_id);

        return redirect()->route('admin.programs.index')->with('status', 'Program updated.');
    }

    private function formData(?Program $program): array
    {
        $user = request()->user();
        $campusIds = $this->scopedCampuses($user)->pluck('id');

        return [
            'program' => $program,
            'campuses' => $this->scopedCampuses($user)->orderBy('code')->get(['id', 'code', 'name_en']),
            'departments' => Department::whereIn('campus_id', $campusIds)->orderBy('code')->get(['id', 'campus_id', 'code', 'name_en']),
            'levels' => EducationLevel::orderBy('code')->get(['id', 'code', 'name_en']),
            'versions' => CurriculumVersion::with('curriculum')->orderBy('version')->get(['id', 'curriculum_id', 'version', 'status']),
        ];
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

    private function assertDepartmentInCampus(?string $departmentId, string $campusId): void
    {
        if ($departmentId === null || $departmentId === '') {
            return;
        }
        abort_unless(Department::whereKey($departmentId)->where('campus_id', $campusId)->exists(), 422);
    }
}
